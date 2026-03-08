<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\RadiologyTemplate;

class RadiologyTemplateSeeder extends Seeder
{
    public function run()
    {
        $templates = [
            [
                'name' => 'Normal Chest X-Ray',
                'modality' => 'X-Ray',
                'content' => "CLINICAL INDICATION: Routine Checkup\n\nTECHNIQUE: PA and Lateral views of the chest.\n\nFINDINGS:\nLungs: Clear bilaterally. No focal consolidation, pleural effusion, or pneumothorax.\nHeart: Cardiac silhouette size is within normal limits.\nMediastinum: Normal contours.\nOsseous Structures: No acute osseous abnormalities.\n\nIMPRESSION: Normal radiograph of the chest.",
                'sections' => [
                    ['title' => 'Clinical Indication', 'content' => 'Routine'],
                    ['title' => 'Technique', 'content' => 'PA and Lateral'],
                    ['title' => 'Findings', 'content' => 'Lungs are clear bilaterally.'],
                    ['title' => 'Impression', 'content' => 'Normal Study']
                ]
            ],
            [
                'name' => 'Abdominal Ultrasound - Normal',
                'modality' => 'Ultrasound',
                'content' => "CLINICAL INDICATION: Abdominal pain\n\nFINDINGS:\nLiver: Normal size and echotexture. No focal lesions.\nGallbladder: Normal. No gallstones or wall thickening.\nBiliary Ducts: No intrahepatic or extrahepatic biliary dilatation.\nPancreas: Unremarkable.\nKidneys: Normal size and echogenicity.\nSpleen: Unremarkable.\n\nIMPRESSION: Normal complete abdominal ultrasound.",
                'sections' => [
                    ['title' => 'Liver', 'content' => 'Normal size and echotexture.'],
                    ['title' => 'Gallbladder', 'content' => 'No stones.'],
                    ['title' => 'Kidneys', 'content' => 'Normal size.'],
                    ['title' => 'Impression', 'content' => 'Unremarkable Abdomen']
                ]
            ],
            [
                'name' => 'CT Brain - Stroke Protocol',
                'modality' => 'CT Scan',
                'content' => "CLINICAL INDICATION: Suspected Stroke\n\nTECHNIQUE: Non-contrast axial CT of the head.\n\nFINDINGS:\nBrain Parenchyma: No acute intracranial hemorrhage. No established territorial infarct.\nVentricular System: Normal size and configuration.\nExtra-axial spaces: No subarachnoid hemorrhage or extra-axial fluid collection.\n\nIMPRESSION: No acute intracranial hemorrhage or mass effect.",
                'sections' => [
                    ['title' => 'Indication', 'content' => 'Suspected Stroke'],
                    ['title' => 'Findings', 'content' => 'No hemorrhage or infarct seen.'],
                    ['title' => 'Impression', 'content' => 'Normal CT Head']
                ]
            ]
        ];

        foreach ($templates as $t) {
            RadiologyTemplate::firstOrCreate(['name' => $t['name']], $t);
        }
    }
}
