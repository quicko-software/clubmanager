<?php

declare(strict_types=1);

namespace Quicko\Clubmanager\Mail\Generator;

use Quicko\Clubmanager\Mail\Generator\Arguments\MemberUidArguments;
use Quicko\Clubmanager\Records\CachedMemberRecordRepository;
use Quicko\Clubmanager\Records\MemberRecordRepository;
use Quicko\Mailjournal\Mail\Generator\Arguments\BaseMailGeneratorArguments;
use Quicko\Mailjournal\Mail\Generator\BaseMailGenerator;
use TYPO3\CMS\Core\Exception\SiteNotFoundException;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;

abstract class BaseMemberUidMailGenerator extends BaseMailGenerator
{
  /**
   * Default language of the site that contains the member's folder. Without a site the mail is still
   * generated; null leaves the language to TYPO3's own detection, as before the site language was used.
   */
  protected function getMailLanguage(int $pageId): ?string
  {
    try {
      return GeneralUtility::makeInstance(SiteFinder::class)
        ->getSiteByPageId($pageId)
        ->getDefaultLanguage()
        ->getLocale()
        ->getLanguageCode();
    } catch (SiteNotFoundException) {
      return null;
    }
  }

  /**
   * @var ?array<string, mixed>
   */
  private ?array $member = null;

  public function getMailTo(BaseMailGeneratorArguments $args): string
  {
    $member = $this->getMemberFromArgs($args);
    if (!$member) {
      return '?';
    }
    $address_email = $member['fe_users_email'];

    return $address_email ?? '';
  }

  public function getIdent(BaseMailGeneratorArguments $args): string
  {
    $member = $this->getMemberFromArgs($args);
    if (!$member) {
      return '?';
    }

    return $member['ident'] ?? '';
  }

  public function getFirstname(BaseMailGeneratorArguments $args): string
  {
    $member = $this->getMemberFromArgs($args);
    if (!$member) {
      return '?';
    }

    return $member['firstname'] ?? '';
  }

  public function getLastname(BaseMailGeneratorArguments $args): string
  {
    $member = $this->getMemberFromArgs($args);
    if (!$member) {
      return '?';
    }

    return $member['lastname'] ?? '';
  }

  /**
   * @return array<string, mixed>|null
   */
  protected function getMemberFromArgs(BaseMailGeneratorArguments $args): array|null
  {
    /** @var MemberUidArguments $memberArgs */
    $memberArgs = $args;

    if ($this->member && $this->member['uid'] == $memberArgs->memberUid) {
      return $this->member;
    }
    $repo = $this->getMemberRepo();

    if (property_exists($memberArgs, 'memberUid') && $memberArgs->memberUid) {
      $m = $repo->findByUid($memberArgs->memberUid);
      if ($m) {
        $this->member = $m;

        return $m;
      }
    }

    return null;
  }

  protected function getMemberRepo(): MemberRecordRepository
  {
    if ($this->useCachedRepository) {
      /** @var MemberRecordRepository $repo */
      $repo = GeneralUtility::makeInstance(CachedMemberRecordRepository::class);
    } else {
      /** @var MemberRecordRepository $repo */
      $repo = GeneralUtility::makeInstance(MemberRecordRepository::class);
    }

    return $repo;
  }
}
