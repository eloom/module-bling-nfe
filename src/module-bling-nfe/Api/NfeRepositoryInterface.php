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

namespace Eloom\BlingNfe\Api;

use Eloom\BlingNfe\Api\Data\NfeInterface;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;

interface NfeRepositoryInterface {

  /**
   * Save Nfe
   *
   * @param NfeInterface $nfe
   * @return NfeInterface
   * @throws LocalizedException
   */
  public function save(NfeInterface $nfe): NfeInterface;

  /**
   * Retrieve Nfe
   *
   * @param string $nfeId
   * @return NfeInterface
   * @throws LocalizedException
   */
  public function get($nfeId): NfeInterface;

  /**
   * Retrieve Nfe matching the specified criteria.
   *
   * @param SearchCriteriaInterface $searchCriteria
   * @return NfeSearchResultsInterface
   * @throws LocalizedException
   */
  public function getList(SearchCriteriaInterface $searchCriteria): NfeSearchResultsInterface;

  /**
   * Delete Nfe
   *
   * @param NfeInterface $nfe
   * @return bool true on success
   * @throws LocalizedException
   */
  public function delete(NfeInterface $nfe): bool;

  /**
   * Delete Nfe by ID
   *
   * @param string $nfeId
   * @return bool true on success
   * @throws NoSuchEntityException
   * @throws LocalizedException
   */
  public function deleteById($nfeId): bool;
}

