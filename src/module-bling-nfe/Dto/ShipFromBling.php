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

namespace Eloom\BlingNfe\Dto;

class ShipFromBling {

  public function __construct(private $method, private $code, private $tracker) {
  }

  public function getMethod() {
    return $this->method;
  }

  public function getCode() {
    return $this->code;
  }

  public function getTracker() {
    return $this->tracker;
  }

  public function isTrackerFromNfeNumber() {
    return $this->tracker == 'nfe';
  }
}
