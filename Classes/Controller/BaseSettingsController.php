<?php

namespace Quicko\Clubmanager\Controller;

use Quicko\Clubmanager\Domain\Model\Member;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Http\PropagateResponseException;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;
use TYPO3\CMS\Frontend\Controller\ErrorController;

class BaseSettingsController extends ActionController
{
  /**
   * #6438: Öffentliche Detailseiten zeigen nur aktive Mitglieder und deren Standorte, wie die
   * Listen (findPublicActive). Alles andere antwortet mit "Seite nicht gefunden".
   *
   * @throws PropagateResponseException
   */
  protected function denyUnlessActiveMember(?Member $member): void
  {
    if ($member?->getState() === Member::STATE_ACTIVE) {
      return;
    }
    throw new PropagateResponseException(
      GeneralUtility::makeInstance(ErrorController::class)->pageNotFoundAction($this->request, 'Member is not publicly available'),
      1796385600
    );
  }

  /**
   * #6441: Ein übergebenes Argument, das zu keinem Datensatz aufgelöst wurde (ausgeblendet,
   * gelöscht oder unbekannte UID), antwortet mit "Seite nicht gefunden". Ohne Argument bleibt
   * der Aufruf erlaubt, damit mehrere Detail-Plugins auf einer Seite stehen können.
   *
   * @throws PropagateResponseException
   */
  protected function denyIfArgumentIsUnresolved(string $argumentName, ?object $resolved): void
  {
    if ($resolved !== null || !$this->request->hasArgument($argumentName)) {
      return;
    }
    $submitted = $this->request->getArgument($argumentName);
    if ($submitted === null || $submitted === '' || $submitted === []) {
      return;
    }
    throw new PropagateResponseException(
      GeneralUtility::makeInstance(ErrorController::class)->pageNotFoundAction($this->request, 'Record is not available'),
      1796817600
    );
  }

  protected function setDefaultSettingsIfRequired(): void
  {
    $this->updateDefaultSettingsIfRequired();
    $this->view->assign('settings', $this->settings);
  }

  protected function updateDefaultSettingsIfRequired(): void
  {
    /** @var ExtensionConfiguration $config */
    $config = GeneralUtility::makeInstance(ExtensionConfiguration::class);
    if (empty($this->settings['detailCityPage'])) {
      $this->settings['detailCityPage'] = $config->get('clubmanager', 'defaultDetailCityPage');
    }
    if (empty($this->settings['detailMemberPage'])) {
      $this->settings['detailMemberPage'] = $config->get('clubmanager', 'defaultDetailMemberPage');
    }
    if (empty($this->settings['detailLocationPage'])) {
      $this->settings['detailLocationPage'] = $config->get('clubmanager', 'defaultDetailLocationPage');
    }
    if (empty($this->settings['uidCategoryMember'])) {
      $this->settings['uidCategoryMember'] = $config->get('clubmanager', 'uidCategoryMember');
    }
    if (empty($this->settings['uidCategoryLocation'])) {
      $this->settings['uidCategoryLocation'] = $config->get('clubmanager', 'uidCategoryLocation');
    }
  }
}
