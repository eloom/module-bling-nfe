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

namespace Eloom\BlingNfe\Helper;

use Eloom\BlingNfe\Dto\OrderStatus;
use Eloom\BlingNfe\Dto\ShipFromBling;
use Eloom\BlingNfe\Dto\ShipToBling;
use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Helper\Context;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\Unserialize\Unserialize;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;

class Data extends AbstractHelper {

  const XML_PATH_AR_ACTIVE = 'eloom_bling/nfe_ar/active';

  const XML_PATH_AR_COMMENT = 'eloom_bling/nfe_ar/comment';

  const XML_PATH_AR_ORDER_STATUS = 'eloom_bling/nfe_ar/order_status';

  const XML_PATH_SHIPPING_TO_BLING = 'eloom_bling/nfe_shipping/to_bling';

  const XML_PATH_TRACKING_STATUS_TO_SHIPPING = 'eloom_bling/nfe_tracking/status_to_shipping';

  const XML_PATH_TRACKING_FROM_BLING = 'eloom_bling/nfe_tracking/from_bling';

  public function __construct(Context                       $context,
                              private StoreManagerInterface $storeManager) {
    parent::__construct($context);
  }

  public function isActiveAR($storeId) {
    return (bool)$this->scopeConfig->getValue(self::XML_PATH_AR_ACTIVE, ScopeInterface::SCOPE_STORE, $storeId);
  }

  public function getCommentAR($storeId) {
    return $this->scopeConfig->getValue(self::XML_PATH_AR_COMMENT, ScopeInterface::SCOPE_STORE, $storeId);
  }

  public function getOrderStatusToShip($storeId) {
    return $this->scopeConfig->getValue(self::XML_PATH_TRACKING_STATUS_TO_SHIPPING, ScopeInterface::SCOPE_STORE, $storeId);
  }

  private function getSerializedOrderStatusAR($storeId) {
    $value = $this->scopeConfig->getValue(self::XML_PATH_AR_ORDER_STATUS, ScopeInterface::SCOPE_STORE, $storeId);
    if ($this->isSerialized($value)) {
      $unserializer = ObjectManager::getInstance()->get(Unserialize::class);
    } else {
      $unserializer = ObjectManager::getInstance()->get(Json::class);
    }

    return $unserializer->unserialize($value);
  }

  public function isAllowedToGenerateNfeAR($status, $storeId) {
    $isEnabled = false;

    $maps = $this->getSerializedOrderStatusAR($storeId);
    foreach ($maps as $key => $map) {
      if ($status == $map['initial']) {
        $isEnabled = true;
        break;
      }
    }

    return $isEnabled;
  }

  public function getOrderStatusNfeAR($status, $storeId): ?OrderStatus {
    $dto = null;

    $maps = $this->getSerializedOrderStatusAR($storeId);
    foreach ($maps as $key => $map) {
      if ($status == $map['initial']) {
        $dto = new OrderStatus($map['initial'], $map['operation'], $map['final']);
        break;
      }
    }

    return $dto;
  }

  private function getSerializedShipToBling($storeId) {
    $value = $this->scopeConfig->getValue(self::XML_PATH_SHIPPING_TO_BLING, ScopeInterface::SCOPE_STORE, $storeId);
    if ($this->isSerialized($value)) {
      $unserializer = ObjectManager::getInstance()->get(Unserialize::class);
    } else {
      $unserializer = ObjectManager::getInstance()->get(Json::class);
    }

    return $unserializer->unserialize($value);
  }

  public function getShipToBling($method, $storeId): ?ShipToBling {
    $dto = null;

    $maps = $this->getSerializedShipToBling($storeId);
    foreach ($maps as $key => $map) {
      if ($method == $map['method']) {
        $dto = new ShipToBling($map['method'], $map['carrier'], $map['service']);
        break;
      }
    }

    return $dto;
  }

  private function getSerializedShipFromBling($storeId) {
    $value = $this->scopeConfig->getValue(self::XML_PATH_TRACKING_FROM_BLING, ScopeInterface::SCOPE_STORE, $storeId);
    if ($this->isSerialized($value)) {
      $unserializer = ObjectManager::getInstance()->get(Unserialize::class);
    } else {
      $unserializer = ObjectManager::getInstance()->get(Json::class);
    }

    return $unserializer->unserialize($value);
  }

  public function getShipFromBling($method, $storeId): ?ShipFromBling {
    $dto = null;

    $maps = $this->getSerializedShipFromBling($storeId);
    foreach ($maps as $key => $map) {
      if ($method == $map['method']) {
        $dto = new ShipFromBling($map['method'], $map['code'], $map['tracker']);
        break;
      }
    }

    return $dto;
  }

  /**
   * Check if value is a serialized string
   *
   * @param string $value
   * @return boolean
   */
  private function isSerialized($value) {
    return (boolean)preg_match('/^((s|i|d|b|a|O|C):|N;)/', $value);
  }
}
