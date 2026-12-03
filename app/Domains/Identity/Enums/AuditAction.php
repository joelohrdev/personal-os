<?php

namespace App\Domains\Identity\Enums;

enum AuditAction: string
{
    case HouseholdCreated = 'household.created';
    case HouseholdUpdated = 'household.updated';
    case DataExported = 'data.exported';
    case DeletionScheduled = 'household.deletion_scheduled';
    case DeletionCancelled = 'household.deletion_cancelled';
    case MemberInvited = 'member.invited';
    case MemberJoined = 'member.joined';
    case MemberRoleChanged = 'member.role_changed';
    case MemberRemoved = 'member.removed';
    case AiContextShared = 'ai.context_shared';
    case AiSettingsUpdated = 'ai.settings_updated';
    case AiProposalCreated = 'ai.proposal_created';
    case AiProposalApproved = 'ai.proposal_approved';
    case AiProposalRejected = 'ai.proposal_rejected';
    case AiProposalFailed = 'ai.proposal_failed';
}
