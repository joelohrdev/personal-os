<?php

namespace App\Domains\Intelligence\Enums;

/**
 * The only writes an AI may propose. Each runs through an existing domain action.
 */
enum ProposalKind: string
{
    case CreateTask = 'create_task';
    case ScheduleTask = 'schedule_task';
    case CompleteTask = 'complete_task';
    case AddShoppingItems = 'add_shopping_items';
}
