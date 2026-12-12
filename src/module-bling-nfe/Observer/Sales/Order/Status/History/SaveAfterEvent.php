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

namespace Eloom\BlingNfe\Observer\Sales\Order\Status\History;

use Eloom\Bling\Helper\Data as BlingHelper;
use Eloom\Bling\Lib\Http\Store;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Sales\Model\Order\Shipment\TrackFactory;
use Magento\Sales\Model\Order\ShipmentDocumentFactory;
use Magento\Shipping\Model\ShipmentNotifier;
use Psr\Log\LoggerInterface;

class SaveAfterEvent implements ObserverInterface {

  public function __construct(private LoggerInterface         $logger,
                              private TrackFactory            $trackFactory,
                              private ShipmentDocumentFactory $shipmentDocumentFactory,
                              private ShipmentNotifier        $shipmentNotifier,
                              private BlingHelper             $helper) {

  }

  public function execute(Observer $observer) {
    return;
    $history = $observer->getEvent()->getStatusHistory();

    $order = $history->getOrder();
    if (!$order->canShip()) {
      $this->logger->info("Order cannot be shipped", [
        'incrementId' => $order->getIncrementId(),
        'status' => $order->getStatus()
      ]);
    }

    $ea = $history->getExtensionAttributes();
    if ($ea) {
      if ($ea->getTracks() && count($ea->getTracks())) {
        $shipment = $this->shipmentDocumentFactory->create($order);

        foreach ($ea->getTracks() as $track) {
          $trackData = $this->trackFactory->create()->addData([
            'carrier_code' => $track->getCarrierCode(),
            'number' => $track->getTrackNumber(),
            'title' => $track->getTitle(),
          ]);
          //$shipment->addTrack($trackData);
        }

        //$shipment->register();
        //$shipment->getOrder()->setIsInProcess(true);

        try {
          //$shipment->save();
          //$shipment->getOrder()->save();

          //$this->$this->shipmentNotifier->notify($shipment);
        } catch (\Exception $e) {
          $this->logger->critical('Exception', [
            'message' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
          ]);
        }
      }
    }
  }
}
