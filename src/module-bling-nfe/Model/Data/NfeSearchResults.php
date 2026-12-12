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

namespace Eloom\BlingNfe\Model\Data;

use Eloom\BlingNfe\Api\NfeSearchResultsInterface;
use Magento\Framework\Api\SearchResults;

class NfeSearchResults extends SearchResults implements NfeSearchResultsInterface {
  public function getItems() {
    return parent::getItems();
  }

  public function setItems(array $items) {
    return parent::setItems($items);
  }
}
