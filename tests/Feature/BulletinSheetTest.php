<?php

namespace Tests\Feature;

use App\Models\BulletinModel;
use Tests\TestCase;

class BulletinSheetTest extends TestCase
{
    public function test_verification_inconnue_renvoie_page_invalide(): void
    {
        $this->get('/verification/bulletin/pas-un-uuid')->assertOk();
    }

    public function test_sheet_data_vide_si_bulletin_inconnu(): void
    {
        $this->assertSame([], BulletinModel::getSheetData('00000000-0000-4000-8000-000000000000'));
    }
}
