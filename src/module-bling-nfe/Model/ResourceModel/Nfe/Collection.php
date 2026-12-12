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

namespace Eloom\BlingNfe\Model\ResourceModel\Nfe;

use Eloom\BlingNfe\Model\Nfe;
use Eloom\BlingNfe\Model\ResourceModel\Nfe as NfeResource;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

class Collection extends AbstractCollection {

  protected $_idFieldName = 'nfe_id';

  protected function _construct(): void {
    $this->_init(Nfe::class, NfeResource::class);
  }
}
