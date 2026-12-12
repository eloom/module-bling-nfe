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

class OrderStatus {

  public function __construct(private $initial, private $operation, private $final) {
  }

  public function getInitial() {
    return $this->initial;
  }

  public function getOperation() {
    return $this->operation;
  }

  public function getFinal() {
    return $this->final;
  }
}
