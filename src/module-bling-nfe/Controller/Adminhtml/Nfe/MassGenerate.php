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

namespace Eloom\BlingNfe\Controller\Adminhtml\Nfe;

use Eloom\BlingNfe\Helper\Data as Helper;
use Eloom\BlingNfe\Request\CreateNFeDataBuilder as CreateNFeRequestBuilder;
use Eloom\BlingNfe\Response\CreateNFeHandler as CreateNFeRespondeBuilder;
use Eloom\BlingNfe\Service\NfeService;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Message\ManagerInterface;
use Magento\Sales\Model\ResourceModel\Order\CollectionFactory;
use Psr\Log\LoggerInterface;

class MassGenerate extends Action {

  private const PAGE_SIZE = 10;

  public function __construct(Context                          $context,
                              private CollectionFactory        $collectionFactory,
                              private LoggerInterface          $logger,
                              ManagerInterface                 $messageManager,
                              private NfeService               $nfeService,
                              private CreateNFeRequestBuilder  $createNfeRequestBuilder,
                              private CreateNFeRespondeBuilder $createNfeResponseBuilder,
                              private Helper                   $helper) {
    parent::__construct($context);

    $this->messageManager = $messageManager;
  }

  public function execute() {
    $request = $this->getRequest();

    $orderIds = $request->getPost('selected', []);
    if (empty($orderIds)) {
      $this->getMessageManager()->addErrorMessage(__('No orders found.'));
      return $this->_redirect('sales/order/index');
    }

    $collection = $this->collectionFactory->create();
    $collection->addFieldToFilter('entity_id', ['in' => $orderIds]);
    $collection->getSelect()->limit(self::PAGE_SIZE);

    foreach ($collection as $order) {
      try {
        if (!$this->helper->isActiveAR($order->getStoreId())) {
          throw new \Exception("Please enable NF-e / AR generation.");
        }

        $nfeRequest = $this->createNfeRequestBuilder->build($order);
        $nfeResponse = $this->nfeService->create($order->getStoreId(), $nfeRequest);
        $orderNfeResponse = $this->createNfeResponseBuilder->build($nfeResponse);

        $this->messageManager->addSuccess(__("Order %1 - Successfully generated NF-e %2",
          $order->getIncrementId(),
          $orderNfeResponse->getNumero()
        ));

        $this->_eventManager->dispatch('eloom_blingnfe_admin_sales_order_nfe_save',
          [
            'store_id' => $order->getStoreId(),
            'order_id' => $order->getId(),
            'order_status' => $order->getStatus(),
            'nfe' => $orderNfeResponse
          ]
        );
      } catch (\Exception $e) {
        $this->messageManager->addNotice(__($e->getMessage()));
        $this->logger->critical('Exception', [
          'message' => $e->getMessage(),
          'trace' => $e->getTraceAsString()
        ]);
      }

      usleep(NfeService::BLING_REQUEST_INTERVAL_MICROSECONDS);
    }

    return $this->_redirect('sales/order/index');
  }
}
