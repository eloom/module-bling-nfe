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

namespace Eloom\BlingNfe\Observer;

use Eloom\BlingNfe\Api\Data\NfeInterface;
use Eloom\BlingNfe\Api\Data\NfeInterfaceFactory;
use Eloom\BlingNfe\Api\NfeRepositoryInterface;
use Eloom\BlingNfe\Helper\Data as Helper;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Sales\Api\OrderRepositoryInterface;

class NFeSave implements ObserverInterface {

  public function __construct(private NfeRepositoryInterface   $nfeRepository,
                              private NfeInterfaceFactory      $nfeFactory,
                              private SearchCriteriaBuilder    $searchCriteriaBuilder,
                              private Helper                   $helper,
                              private OrderRepositoryInterface $orderRepository) {
  }

  /**
   * @inheritdoc
   */
  public function execute(Observer $observer) {
    $nfeResponse = $observer->getEvent()->getNfe();
    $storeId = $observer->getEvent()->getStoreId();
    $orderId = $observer->getEvent()->getOrderId();
    $orderStatus = $observer->getEvent()->getOrderStatus();
    $dto = $this->helper->getOrderStatusNfeAR($orderStatus, $storeId);

    $searchCriteria = $this->searchCriteriaBuilder
      ->addFilter(NfeInterface::BLING_NUMBER, $nfeResponse->getNumero())
      ->setPageSize(1)
      ->create();

    $existingNfes = $this->nfeRepository->getList($searchCriteria)->getItems();
    $nfeModel = $existingNfes[0] ?? $this->nfeFactory->create();
    if ($nfeModel->getNfeId() === null) {
      $createdAt = new \DateTime('NOW');
      $nfeModel->setCreatedAt($createdAt->format('Y-m-d H:i:s'));
    }

    $nfeModel->setOrderId($orderId);
    $nfeModel->setBlingId($nfeResponse->getId());
    $nfeModel->setBlingNumber($nfeResponse->getNumero());
    $this->nfeRepository->save($nfeModel);

    $order = $this->orderRepository->get($orderId);
    $order->addStatusToHistory($dto->getFinal(), __('NF-e %1 generated', $nfeResponse->getNumero()))
      ->setIsCustomerNotified(true)
      ->save();
  }
}
