<?php

declare(strict_types=1);

namespace Maicol07\SSO\User;

use Maicol07\SSO\User\Traits\TracksChanges;

/**
 * Class Attributes
 */

/**
 * @property string $username
 * @property string $email
 * @property string|null $password
 * @property string $displayName WARNING! This is read only! Overwriting this when updating the user won't do anything! To change the display name use the $nickname variable (beta16+. Nickname extension required).
 * @property string $nickname WARNING! This is write only! To read this attribute use the $displayName property. To change the nickname you must have the nickname extension installed on your Flarum.
 * @property string $avatarUrl
 * @property string $joinTime
 * @property int $discussionCount
 * @property int $commentCount
 * @property bool $canEdit
 * @property bool $canDelete
 * @property bool $canSuspend
 * @property string $bio
 * @property bool $canViewBio
 * @property bool $canEditBio
 * @property bool $canSpamblock
 * @property bool $blocksPd
 * @property bool $cannotBeDirectMessaged
 * @property bool $isBanned
 * @property bool $canBandIP
 * @property array $usernameHistory
 * @property bool $canViewWarnings
 * @property bool $canManageWarnings
 * @property bool $canDeleteWarnings
 * @property int $visibleWarningCount
 */
class Attributes
{
    use TracksChanges;
}
