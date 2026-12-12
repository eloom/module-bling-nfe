<?php
/**
* 
* Bling NFe para Magento 2
* 
* @category     elOOm
* @package      Modulo Bling NFe
* @copyright    Copyright (c) 2026 elOOm (https://eloom.tech)
* @version      1.0.0
* @license      https://opensource.org/licenses/OSL-3.0
* @license      https://opensource.org/licenses/AFL-3.0
*
*/
declare(strict_types=1);

namespace Eloom\BlingNfe\Cron;

use Eloom\Bling\Helper\Data as BlingHelper;
use Eloom\BlingApi\Model\NotasFiscaisTransporteGetDTO;
use Eloom\BlingNfe\Api\NfeRepositoryInterface;
use Eloom\BlingNfe\Helper\Data as Helper;
use Eloom\BlingNfe\Service\NfeService;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Event\ManagerInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Psr\Log\LoggerInterface;

class ShipSyncronize {

  public function __construct(private LoggerInterface          $logger,
                              private NfeRepositoryInterface   $nfeRepository,
                              private SearchCriteriaBuilder    $searchCriteriaBuilder,
                              private OrderRepositoryInterface $orderRepository,
                              private ManagerInterface         $eventManager,
                              private Helper                   $helper,
                              private BlingHelper              $blingHelper,
                              private NfeService               $nfeService) {
  }

  public function execute() {
    $searchCriteria = $this->searchCriteriaBuilder
      ->addFilter('tracking_number', null, 'null')
      ->addFilter('created_at', date('Y-m-d H:i:s', strtotime('-3 day', time())), 'gt')
      ->create();

    $collection = $this->nfeRepository->getList($searchCriteria);
    $list = $collection->getItems();
    $this->logger->info(__("Total NF-e to synchronize: %1", $collection->getTotalCount()));

    if (!$collection->getTotalCount()) {
      return;
    }

    foreach ($list as $model) {
      try {
        $this->logger->info("Synchronizing tracking number", ['blingId' => $model->getBlingId()]);
        $order = $this->orderRepository->get($model->getOrderId());
        if (!$order->canShip()) {
          $this->logger->info("Order cannot be shipped", [
            'incrementId' => $order->getIncrementId(),
            'status' => $order->getStatus()
          ]);
          continue;
        }

        $storeId = $order->getStoreId();
        $statusToShip = $this->helper->getOrderStatusToShip($storeId);
        if ($statusToShip != $order->getStatus()) {
          $this->logger->info("Order status is not allowed to create shipment", [
            'incrementId' => $order->getIncrementId(),
            'status' => $order->getStatus(),
            'status_to_ship' => $statusToShip
          ]);
          continue;
        }

        $nfe = $this->nfeService->get($storeId, $model->getBlingId());
        $transport = $nfe->getTransporte();
        if (!$this->hasTrackingNumber($transport)) {
          continue;
        }

        $model->setTrackingNumber($transport->getTransportador()->getNumeroDocumentoj());
        $this->nfeRepository->save($model);

        $items = [];
        foreach ($order->getAllItems() as $orderItem) {
          $items[] = [
            'order_item_id' => $orderItem->getItemId(),
            'qty' => $orderItem->getQtyOrdered()
          ];
        }

        $shippingDto = $this->helper->getShipFromBling($order->getShippingMethod(), $storeId);
        $this->eventManager->dispatch('eloom_blingnfe_admin_sales_order_nfe_shipment_create', [
            'store_id' => $storeId,
            'order_id' => $model->getOrderId(),
            'can_invoice' => $order->canInvoice(),
            'items' => $items,
            'track_number' => $model->getTrackingNumber(),
            'carrier_title' => $order->getShippingDescription(),
            'carrier_code' => $shippingDto->getCode()
          ]
        );
      } catch (\Exception $e) {
        $this->logger->critical('Exception', [
          'message' => $e->getMessage(),
          'trace' => $e->getTraceAsString()
        ]);
      }

      usleep(NfeService::BLING_REQUEST_INTERVAL_MICROSECONDS);
    }
  }

  private function hasTrackingNumber(NotasFiscaisTransporteGetDTO $transport): bool {
    return $transport != null &&
      $transport->getTransportador() != null &&
      $transport->getTransportador()->getNumeroDocumentoj() != null;
  }
}
