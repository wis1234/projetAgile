<?php

namespace Database\Seeders;

use App\Models\RecruitmentCommune;
use App\Models\RecruitmentSetting;
use App\Models\RecruitmentZone;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BeninGeographySeeder extends Seeder
{
    public function run(): void
    {
        $zones = [
            [
                'code' => 'ZONE-SUD-COTONOU',
                'name' => 'Zone Sud — Littoral & Atlantique',
                'description' => 'Cotonou et les communes de l’Atlantique (Abomey-Calavi, Ouidah, Allada, etc.).',
                'color' => '#2563EB',
                'target_quota' => 40,
                'sort_order' => 1,
                'departments' => ['Littoral', 'Atlantique'],
            ],
            [
                'code' => 'ZONE-SUD-EST',
                'name' => 'Zone Sud-Est — Ouémé & Plateau',
                'description' => 'Porto-Novo, Sèmè-Kpodji, Pobè, Kétou, Sakété et communes environnantes.',
                'color' => '#0891B2',
                'target_quota' => 30,
                'sort_order' => 2,
                'departments' => ['Ouémé', 'Plateau'],
            ],
            [
                'code' => 'ZONE-SUD-OUEST',
                'name' => 'Zone Sud-Ouest — Mono & Couffo',
                'description' => 'Lokossa, Comè, Grand-Popo, Aplahoué, Dogbo et communes environnantes.',
                'color' => '#7C3AED',
                'target_quota' => 25,
                'sort_order' => 3,
                'departments' => ['Mono', 'Couffo'],
            ],
            [
                'code' => 'ZONE-CENTRE',
                'name' => 'Zone Centre — Zou & Collines',
                'description' => 'Abomey, Bohicon, Dassa-Zoumè, Savalou, Savè et communes environnantes.',
                'color' => '#059669',
                'target_quota' => 30,
                'sort_order' => 4,
                'departments' => ['Zou', 'Collines'],
            ],
            [
                'code' => 'ZONE-NORD-EST',
                'name' => 'Zone Nord-Est — Borgou & Alibori',
                'description' => 'Parakou, Tchaourou, Kandi, Malanville, Banikoara et communes environnantes.',
                'color' => '#D97706',
                'target_quota' => 30,
                'sort_order' => 5,
                'departments' => ['Borgou', 'Alibori'],
            ],
            [
                'code' => 'ZONE-NORD-OUEST',
                'name' => 'Zone Nord-Ouest — Atacora & Donga',
                'description' => 'Natitingou, Tanguiéta, Djougou, Bassila et communes environnantes.',
                'color' => '#DC2626',
                'target_quota' => 25,
                'sort_order' => 6,
                'departments' => ['Atacora', 'Donga'],
            ],
        ];

        $zoneByDepartment = [];
        foreach ($zones as $zoneData) {
            $departments = $zoneData['departments'];
            unset($zoneData['departments']);

            $zone = RecruitmentZone::firstOrCreate(
                ['code' => $zoneData['code']],
                $zoneData
            );

            foreach ($departments as $dept) {
                $zoneByDepartment[$dept] = $zone->id;
            }
        }

        // Complete list of Benin's 12 departments and 77 communes
        $benin = [
            'Alibori' => ['Banikoara', 'Gogounou', 'Kandi', 'Karimama', 'Malanville', 'Ségbana'],
            'Atacora' => ['Boukoumbé', 'Cobly', 'Kérou', 'Kouandé', 'Matéri', 'Natitingou', 'Péhunco', 'Tanguiéta', 'Toucountouna'],
            'Atlantique' => ['Abomey-Calavi', 'Allada', 'Kpomassè', 'Ouidah', 'Sô-Ava', 'Toffo', 'Tori-Bossito', 'Zè'],
            'Borgou' => ['Bembéréké', 'Kalalé', "N'Dali", 'Nikki', 'Parakou', 'Pèrèrè', 'Sinendé', 'Tchaourou'],
            'Collines' => ['Bantè', 'Dassa-Zoumè', 'Glazoué', 'Ouèssè', 'Savalou', 'Savè'],
            'Couffo' => ['Aplahoué', 'Djakotomey', 'Dogbo', 'Klouékanmè', 'Lalo', 'Toviklin'],
            'Donga' => ['Bassila', 'Copargo', 'Djougou', 'Ouaké'],
            'Littoral' => ['Cotonou'],
            'Mono' => ['Athiémé', 'Bopa', 'Comè', 'Grand-Popo', 'Houéyogbé', 'Lokossa'],
            'Ouémé' => ['Adjarra', 'Adjohoun', 'Aguégués', 'Akpro-Missérété', 'Avrankou', 'Bonou', 'Dangbo', 'Porto-Novo', 'Sèmè-Kpodji'],
            'Plateau' => ['Adja-Ouèrè', 'Ifangni', 'Kétou', 'Pobè', 'Sakété'],
            'Zou' => ['Abomey', 'Agbangnizoun', 'Bohicon', 'Covè', 'Djidja', 'Ouinhi', 'Za-Kpota', 'Zagnanado', 'Zogbodomey'],
        ];

        $aliasesMap = [
            'Abomey-Calavi' => ['Calavi', 'Abomey Calavi', 'Godomey', 'Akassato', 'Togoudo'],
            'Porto-Novo' => ['Porto Novo', 'Portonovo', 'Hogbonou'],
            'Sèmè-Kpodji' => ['Seme-Kpodji', 'Seme Kpodji', 'Sèmè', 'Ekpè', 'Pk10'],
            'Cotonou' => ['Ctn', 'Akpakpa', 'Cadjehoun', 'Fidjrossè', 'Agla', 'Menontin'],
            'Dassa-Zoumè' => ['Dassa', 'Dassa Zoume'],
            'Akpro-Missérété' => ['Akpro Misserete', 'Misserete'],
            'Adja-Ouèrè' => ['Adja Ouere'],
            'Tori-Bossito' => ['Tori Bossito', 'Tori'],
            'Grand-Popo' => ['Grand Popo'],
            'Za-Kpota' => ['Za Kpota'],
            'Sô-Ava' => ['So-Ava', 'So Ava'],
            "N'Dali" => ['Ndali', 'N Dali'],
        ];

        foreach ($benin as $department => $communes) {
            foreach ($communes as $communeName) {
                $slug = Str::slug($department . '-' . $communeName);
                RecruitmentCommune::firstOrCreate(
                    ['slug' => $slug],
                    [
                        'zone_id' => $zoneByDepartment[$department] ?? null,
                        'department' => $department,
                        'name' => $communeName,
                        'aliases' => $aliasesMap[$communeName] ?? [],
                        'is_active' => true,
                    ]
                );
            }
        }

        // Default non-secret operational settings
        $defaults = [
            ['key' => 'project_name', 'value' => "CKDev — Projet Normes de Genre (Recrutement)", 'type' => 'string', 'group' => 'general', 'description' => 'Nom du projet de recrutement affiché dans le module'],
            ['key' => 'organization_name', 'value' => 'CKDev / KEMT Center', 'type' => 'string', 'group' => 'general', 'description' => 'Organisation responsable du recrutement'],
            ['key' => 'campaign_active', 'value' => true, 'type' => 'boolean', 'group' => 'general', 'description' => 'Campagne de recrutement ouverte'],
            ['key' => 'auto_extract_documents', 'value' => true, 'type' => 'boolean', 'group' => 'extraction', 'description' => 'Lancer automatiquement l’extraction structurée des CV reçus'],
            ['key' => 'require_manual_verification', 'value' => true, 'type' => 'boolean', 'group' => 'extraction', 'description' => 'Exiger une vérification humaine des données extraites'],
            ['key' => 'never_auto_reject', 'value' => true, 'type' => 'boolean', 'group' => 'workflow', 'description' => 'Interdire tout rejet automatique basé sur les données extraites'],
            ['key' => 'flag_potential_duplicates', 'value' => true, 'type' => 'boolean', 'group' => 'workflow', 'description' => 'Détecter et signaler automatiquement les doublons potentiels'],
            ['key' => 'allowed_document_extensions', 'value' => ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'], 'type' => 'json', 'group' => 'documents', 'description' => 'Extensions de fichiers autorisées'],
            ['key' => 'max_document_size_kb', 'value' => 10240, 'type' => 'integer', 'group' => 'documents', 'description' => 'Taille maximale autorisée par document (en Ko)'],
            ['key' => 'review_sla_hours', 'value' => 48, 'type' => 'integer', 'group' => 'workflow', 'description' => 'Délai cible de revue d’une candidature (en heures)'],
        ];

        foreach ($defaults as $setting) {
            if (!RecruitmentSetting::query()->where('key', $setting['key'])->exists()) {
                RecruitmentSetting::setValue(
                    $setting['key'],
                    $setting['value'],
                    $setting['type'],
                    $setting['group'],
                    $setting['description']
                );
            }
        }
    }
}
