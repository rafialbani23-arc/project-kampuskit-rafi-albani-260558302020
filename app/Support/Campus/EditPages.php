<?php

namespace App\Support\Campus;

use App\Models\BudgetTransaction;
use App\Models\CampusEvent;
use App\Models\EmergencyContact;
use App\Models\ForumReply;
use App\Models\ForumTopic;
use App\Models\Opportunity;

class EditPages
{
    public const ALL = [
        'budget' => ['/budget/{record}/edit', BudgetTransaction::class, 'campus.budget-editor', 'Edit transaksi', 'campus.budget'],
        'opportunities' => ['/opportunities/{record}/edit', Opportunity::class, 'campus.opportunity-editor', 'Edit peluang', 'campus.opportunities'],
        'events' => ['/events/{record}/edit', CampusEvent::class, 'campus.event-editor', 'Edit kegiatan', 'campus.events'],
        'hotline' => ['/hotline/{record}/edit', EmergencyContact::class, 'campus.hotline-editor', 'Edit kontak', 'campus.hotline'],
        'forum' => ['/forum/{record}/edit', ForumTopic::class, 'campus.forum-editor', 'Edit topik', 'campus.forum'],
        'forum.replies' => ['/forum/replies/{record}/edit', ForumReply::class, 'campus.forum-reply-editor', 'Edit balasan', 'campus.forum'],
    ];
}
