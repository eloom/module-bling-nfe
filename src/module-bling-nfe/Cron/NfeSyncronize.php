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
use Eloom\BlingNfe\Api\NfeRepositoryInterface;
use Eloom\BlingNfe\Helper\Data as Helper;
use Eloom\BlingNfe\Service\NfeService;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Sales\Api\OrderRepositoryInterface;
use Psr\Log\LoggerInterface;

class NfeSyncronize {

  public function __construct(private LoggerInterface          $logger,
                              private NfeRepositoryInterface   $nfeRepository,
                              private SearchCriteriaBuilder    $searchCriteriaBuilder,
                              private OrderRepositoryInterface $orderRepository,
                              private Helper                   $helper,
                              private BlingHelper              $blingHelper,
                              private NfeService               $nfeService) {
  }

  public function execute() {
    $searchCriteria = $this->searchCriteriaBuilder
      ->addFilter('access_key', null, 'null')
      ->addFilter('created_at', date('Y-m-d H:i:s', strtotime('-1 day', time())), 'gt')
      ->create();

    $collection = $this->nfeRepository->getList($searchCriteria);
    $list = $collection->getItems();
    $this->logger->info(__("Total NF-e to synchronize: %1", $collection->getTotalCount()));

    if (!$collection->getTotalCount()) {
      return;
    }

    foreach ($list as $model) {
      try {
        $this->logger->info("Synchronizing access key", ['blingId' => $model->getBlingId()]);
        $order = $this->orderRepository->get($model->getOrderId());
        $storeId = $order->getStoreId();
        $nfe = $this->nfeService->get($storeId, $model->getBlingId());
        if ($nfe->getChaveAcesso() == null) {
          continue;
        }
        $model->setAccessKey($nfe->getChaveAcesso());
        $model->setDanfeUrl($nfe->getLinkDanfe());
        $this->nfeRepository->save($model);

        $comment = $this->helper->getCommentAR($storeId);
        $comment = sprintf(__($comment), $model->getBlingNumber(), $nfe->getChaveAcesso());

        $order->addStatusToHistory($order->getStatus(), $comment)
          ->setIsCustomerNotified(true)
          ->save();
      } catch (\Exception $e) {
        $this->logger->critical('Exception', [
          'message' => $e->getMessage(),
          'trace' => $e->getTraceAsString()
        ]);
      }

      usleep(NfeService::BLING_REQUEST_INTERVAL_MICROSECONDS);
    }
  }
}
