<?php

namespace Quicko\Clubmanager\Domain\Repository;

use DateTime;
use Quicko\Clubmanager\Domain\Model\Member;
use TYPO3\CMS\Extbase\Persistence\QueryInterface;
use TYPO3\CMS\Extbase\Persistence\QueryResultInterface;
use TYPO3\CMS\Extbase\Persistence\Repository;

/**
 * @template T of Member
 *
 * @extends Repository<Member>
 */
class MemberRepository extends Repository
{
  use PersistAndRefetchTrait;

  /**
   * Summary of findByFeUserName.
   *
   * @return T|null
   */
  public function findByFeUserName(string $feUserName): ?object
  {
    $query = $this->createQuery();
    $this->commonQueryRestrictions($query);
    $query->matching(
      $query->logicalAnd(
        $query->equals('feuser.username', $feUserName),
        $query->equals('state', Member::STATE_ACTIVE)
      )
    );

    $member = $query->execute()->getFirst();

    return $member;
  }

  /**
   * Summary of findByFeUserNameWithHiddenLocations.
   *
   * @return T|null
   */
  public function findByFeUserNameWithHiddenLocations(LocationRepository $locationRepository, string $feUserName): ?object
  {
    $member = $this->findByFeUserName($feUserName);
    if ($member && $memberUid = $member->getUid()) {
      $loc = $locationRepository->findMainLocByMemberUidWithHidden($memberUid);
      if ($loc) {
        $member->setMainLocation($loc);
      }
      $subLocs = $locationRepository->findSubLocsByMemberUidWithHidden($memberUid);

      foreach ($subLocs as $subLoc) {
        $member->getSubLocations()->attach($subLoc);
      }
    }

    return $member;
  }

  /**
   * Applies the common query settings profile shared by the custom finder
   * methods of this repository.
   *
   * The default profile lifts all storage page and enable field restrictions,
   * because most custom finders operate on records regardless of visibility
   * or storage page. Callers wanting a different profile must pass the flags
   * explicitly.
   *
   * @param QueryInterface<Member> $query
   * @param bool $ignoreEnableFields if TRUE, all enable fields are ignored. In
   *                                 combination with $fieldsToIgnore, only the
   *                                 listed fields are ignored. If FALSE, all
   *                                 enable fields are respected, regardless of
   *                                 $fieldsToIgnore.
   * @param bool $respectStoragePage if FALSE, records are not restricted to
   *                                 the configured storage pages.
   * @param bool $includeDeleted if TRUE, deleted records are included in the
   *                             result. This cannot be combined with
   *                             $ignoreEnableFields = FALSE: the core throws
   *                             an InconsistentQuerySettingsException (1460975922)
   *                             in frontend context at query execution time.
   * @param string[] $fieldsToIgnore enable fields to ignore, given as the
   *                                 enablecolumns KEYS from TCA ('disabled',
   *                                 'starttime', 'endtime', 'fe_group'), not
   *                                 the column names. Only effective with
   *                                 $ignoreEnableFields = TRUE, and only
   *                                 honoured in frontend context: the backend
   *                                 branch of the extbase query parser ignores
   *                                 this list completely and drops all enable
   *                                 field constraints instead.
   */
  protected function commonQueryRestrictions(QueryInterface $query, bool $ignoreEnableFields = true, bool $respectStoragePage = false, bool $includeDeleted = false, array $fieldsToIgnore = []): void
  {
    $querySettings = $query->getQuerySettings();
    $querySettings->setIgnoreEnableFields($ignoreEnableFields);
    $querySettings->setRespectStoragePage($respectStoragePage);
    $querySettings->setIncludeDeleted($includeDeleted);
    if (!empty($fieldsToIgnore)) {
      $querySettings->setEnableFieldsToBeIgnored($fieldsToIgnore);
    }
  }

  /**
   * @return QueryResultInterface<T>
   */
  public function findAllEndedWithWrongState(DateTime $refDate): iterable
  {
    $query = $this->createQuery();
    $this->commonQueryRestrictions($query);
    $query->matching(
      $query->logicalAnd(
        $query->equals('state', Member::STATE_ACTIVE),
        $query->lessThanOrEqual('endtime', $refDate),
        $query->greaterThan('endtime', 0),
        $query->logicalNot(
          $query->equals('endtime', null)
        )
      )
    );

    return $query->execute();
  }

  /**
   * @return QueryResultInterface<T>
   */
  public function findAllCanceleddWithWrongState(): iterable
  {
    $query = $this->createQuery();
    $this->commonQueryRestrictions($query);
    $query->matching(
      $query->logicalAnd(
        $query->equals('state', Member::STATE_CANCELLED),
        $query->logicalOr(
          $query->equals('endtime', null),
          $query->equals('endtime', 0)
        )
      )
    );

    return $query->execute();
  }

  /**
   * Summary of findAllActiveInPid.
   *
   * @return QueryResultInterface<T>
   */
  public function findAllActiveInPid(int $pid, DateTime $endDate): iterable
  {
    $query = $this->createQuery();
    $this->commonQueryRestrictions($query, fieldsToIgnore: ['endtime', 'starttime']);
    $query->matching(
      $query->logicalAnd(
        $query->equals('pid', $pid),
        $query->logicalOr(
          $query->equals('endtime', null),
          $query->equals('endtime', 0),
          $query->lessThanOrEqual('endtime', $endDate)
        ),
        $query->logicalOr(
          $query->equals('state', Member::STATE_ACTIVE),
          $query->equals('state', Member::STATE_SUSPENDED)
        )
      )
    );

    return $query->execute();
  }

  /**
   * Summary of findOneByEmailAndPid.
   *
   * @return QueryResultInterface<T>
   */
  public function findOneByEmailAndPid(string $email, int $pid): iterable
  {
    $query = $this->createQuery();
    // but not: ->setIgnoreEnabledFields(true) because we want all active, visible etc. user
    $this->commonQueryRestrictions($query, ignoreEnableFields: false);
    $constraints = [
      $query->equals('email', $email),
      $query->equals('pid', $pid),
    ];

    $result = $query->matching($query->logicalAnd(...$constraints))
        ->execute();

    return $result;
  }

  /**
   * @param int[] $memberPidList
   *                             list of pids where to look for members, e.g. [12,488,7] or null
   *
   * @return QueryResultInterface<T>
   */
  public function findMemberRoRemind(int $minDaysSinceLastEmail, array $memberPidList): iterable
  {
    $query = $this->createQuery();
    // but not: ->setIgnoreEnabledFields(true) because we want all active, visible etc. user
    $this->commonQueryRestrictions($query, ignoreEnableFields: false);

    $minElapsedTimeSec = $minDaysSinceLastEmail * 24 * 60 * 60;
    $xDaysAgoSec = time() - $minElapsedTimeSec;

    $constraints = [
      $query->equals('state', Member::STATE_ACTIVE), // only active member
      $query->equals('feuser.lastlogin', 0), // that never logged in
      $query->lessThan('feuser.lastreminderemailsent', $xDaysAgoSec), // and who got their last reminder at least X days ago
    ];
    if (count($memberPidList) > 0) {
      $constraints[] = $query->in('pid', $memberPidList);
    }

    $result = $query->matching($query->logicalAnd(...$constraints))
        ->execute();

    return $result;
  }

  /**
   * Summary of findActivePublic.
   *
   * @param string[] $sorting
   *
   * @return QueryResultInterface<T>
   */
  public function findActivePublic(?array $sorting = null): iterable
  {
    $query = $this->createQuery();
    $query->matching($query->equals('state', Member::STATE_ACTIVE));
    if ($sorting != null) {
      $query->setOrderings($sorting);
    }

    return $query->execute();
  }

  /**
   * Summary of findByUidWithoutStoragePage.
   *
   * @return T|null
   */
  public function findByUidWithoutStoragePage(int $uid, bool $includeDeleted = false): ?object
  {
    $query = $this->createQuery();
    $this->commonQueryRestrictions($query, includeDeleted: $includeDeleted);
    $constraints = [
      $query->equals('uid', $uid),
    ];

    $result = $query->matching($query->logicalAnd(...$constraints))
        ->execute()
        ->getFirst();

    return $result;
  }

  /**
   * @param int[] $uids
   *
   * @return QueryResultInterface<T>
   */
  public function findAllByUids(array $uids, bool $includeDeleted = false): iterable
  {
    $query = $this->createQuery();
    $this->commonQueryRestrictions($query, includeDeleted: $includeDeleted);

    $constraints = [
      $query->in('uid', $uids),
    ];

    $result = $query->matching($query->logicalAnd(...$constraints))
        ->execute();

    return $result;
  }
}
