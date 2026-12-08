<?php

namespace App\Support\Campus;

class CreatePages
{
    public const ALL = [
        'budget' => ['/budget/create', 'campus.budget-create', 'Catat transaksi', 'campus.budget'],
        'opportunities' => ['/opportunities/create', 'campus.opportunity-create', 'Bagikan peluang', 'campus.opportunities'],
        'events' => ['/events/create', 'campus.event-create', 'Tambah kegiatan', 'campus.events'],
        'hotline' => ['/hotline/create', 'campus.hotline-create', 'Tambah kontak', 'campus.hotline'],
        'forum' => ['/forum/create', 'campus.forum-create', 'Buat topik', 'campus.forum'],
    ];
}
