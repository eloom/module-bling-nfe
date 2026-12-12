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
use Eloom\BlingNfe\Request\CreateNFeDataBuilder;
use Eloom\BlingNfe\Service\NfeService;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Response\Http\FileFactory;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Controller\Result\RawFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Registry;
use Magento\Framework\Translate\InlineInterface;
use Magento\Framework\View\Result\LayoutFactory;
use Magento\Framework\View\Result\PageFactory;
use Magento\Sales\Api\OrderManagementInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Controller\Adminhtml\Order;
use Psr\Log\LoggerInterface;

class Index extends Order {

  public function __construct(Context                      $context,
                              Registry                     $coreRegistry,
                              FileFactory                  $fileFactory,
                              InlineInterface              $translateInline,
                              PageFactory                  $resultPageFactory,
                              JsonFactory                  $resultJsonFactory,
                              LayoutFactory                $resultLayoutFactory,
                              RawFactory                   $resultRawFactory,
                              OrderManagementInterface     $orderManagement,
                              OrderRepositoryInterface     $orderRepository,
                              LoggerInterface              $logger,
                              private NfeService           $nfeService,
                              private CreateNFeDataBuilder $createNfeRequestBuilder,
                              private Helper               $helper) {
    parent::__construct($context,
      $coreRegistry,
      $fileFactory,
      $translateInline,
      $resultPageFactory,
      $resultJsonFactory,
      $resultLayoutFactory,
      $resultRawFactory,
      $orderManagement,
      $orderRepository,
      $logger);
  }

  public function execute() {
    $order = $this->_initOrder();
    if (!$order) {
      $this->messageManager->addErrorMessage(__('No orders found.'));
      return $this->_redirect('sales/order/index');
    }

    try {
      if (!$this->helper->isActiveAR($order->getStoreId())) {
        throw new LocalizedException(__('Please enable NF-e / AR generation.'));
      }
      $this->logger->info(__('Generating NF-e for the Order %1', $order->getId()));

      $orderNfeRequest = $this->createNfeRequestBuilder->build($order);
      $nfeResponse = $this->nfeService->create($order->getStoreId(), $orderNfeRequest);

      $this->messageManager->addSuccess(__("Order %1 - Successfully generated NF-e %2",
        $order->getIncrementId(),
        $nfeResponse->getNumero()
      ));

      $this->_eventManager->dispatch('eloom_blingnfe_admin_sales_order_nfe_save', [
          'store_id' => $order->getStoreId(),
          'order_id' => $order->getId(),
          'order_status' => $order->getStatus(),
          'nfe' => $nfeResponse
        ]
      );
    } catch (\Exception $e) {
      $this->messageManager->addNotice(__($e->getMessage()));
      $this->logger->critical('Exception', [
        'message' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
      ]);
    }

    return $this->resultRedirectFactory->create()->setPath('sales/order/view', ['order_id' => $order->getId()]);
  }
}
