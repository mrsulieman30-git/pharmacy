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
                'name' => 'Chest X-Ray (Normal)',
                'modality' => 'X-Ray',
                'content' => "Clinical indication: Routine check\nExam: Chest X-Ray, PA\n\nTechnique:\nChest radiograph obtained in standard PA view.\n\nFindings:\nCardiomediastinal silhouette: Normal size and contour.\nLungs/Pleura: Clear bilaterally, no consolidation, effusion, or pneumothorax.\nHila: Normal.\nDiaphragm: Normal contour.\nBones/soft tissues: No abnormality.\n\nImpression:\nNormal chest radiograph.",
                'sections' => [
                    ['title' => 'Technique', 'content' => 'Chest radiograph obtained in standard PA view.'],
                    ['title' => 'Findings', 'content' => "Cardiomediastinal silhouette: Normal size and contour.\nLungs/Pleura: Clear bilaterally, no consolidation, effusion, or pneumothorax.\nHila: Normal.\nDiaphragm: Normal contour.\nBones/soft tissues: No abnormality."],
                    ['title' => 'Impression', 'content' => 'Normal chest radiograph.']
                ]
            ],
            [
                'name' => 'Ultrasound Abdomen (Normal)',
                'modality' => 'Ultrasound',
                'content' => "Clinical indication: Routine evaluation\nExam: Ultrasound Abdomen\n\nTechnique:\nReal-time ultrasound of the abdomen performed.\n\nFindings:\nLiver: Normal size, homogeneous echotexture, no focal lesion.\nGallbladder: Normal wall thickness, no stones or sludge.\nBile ducts: Not dilated.\nPancreas: Normal in size and echotexture.\nSpleen: Normal size and echotexture.\nRight kidney: Normal size, no hydronephrosis or calculi.\nLeft kidney: Normal size, no hydronephrosis or calculi.\nAorta/IVC: Normal caliber.\nFree fluid: None detected.\n\nImpression:\nNormal abdominal ultrasound.",
                'sections' => [
                    ['title' => 'Technique', 'content' => 'Real-time ultrasound of the abdomen performed.'],
                    ['title' => 'Findings', 'content' => "Liver: Normal size, homogeneous echotexture, no focal lesion.\nGallbladder: Normal wall thickness, no stones or sludge.\nBile ducts: Not dilated.\nPancreas: Normal in size and echotexture.\nSpleen: Normal size and echotexture.\nRight kidney: Normal size, no hydronephrosis or calculi.\nLeft kidney: Normal size, no hydronephrosis or calculi.\nAorta/IVC: Normal caliber.\nFree fluid: None detected."],
                    ['title' => 'Impression', 'content' => 'Normal abdominal ultrasound.']
                ]
            ],
            [
                'name' => 'CT Head (Normal)',
                'modality' => 'CT Scan',
                'content' => "Clinical indication: Headache\nExam: CT Head without contrast\n\nTechnique:\nAxial CT images obtained.\n\nFindings:\nBrain parenchyma: Normal attenuation.\nHemorrhage: None.\nMidline shift: None.\nVentricles/cisterns: Normal size and configuration.\nSkull: Intact.\nSinuses/mastoids: Clear.\n\nImpression:\nNormal CT brain study.",
                'sections' => [
                    ['title' => 'Technique', 'content' => 'Axial CT images obtained.'],
                    ['title' => 'Findings', 'content' => "Brain parenchyma: Normal attenuation.\nHemorrhage: None.\nMidline shift: None.\nVentricles/cisterns: Normal size and configuration.\nSkull: Intact.\nSinuses/mastoids: Clear."],
                    ['title' => 'Impression', 'content' => 'Normal CT brain study.']
                ]
            ],
            [
                'name' => 'Ultrasound Pelvis (Normal)',
                'modality' => 'Ultrasound',
                'content' => "Clinical indication: Routine evaluation\nExam: Pelvic Ultrasound\n\nTechnique:\nTransabdominal ultrasound performed.\n\nFindings:\nUterus: Normal size and echotexture.\nEndometrium: Normal thickness for age.\nRight ovary: Normal size, no cyst or mass.\nLeft ovary: Normal size, no cyst or mass.\nCul-de-sac: No free fluid.\nBladder: Normal appearance.\n\nImpression:\nNormal pelvic ultrasound.",
                'sections' => [
                    ['title' => 'Technique', 'content' => 'Transabdominal ultrasound performed.'],
                    ['title' => 'Findings', 'content' => "Uterus: Normal size and echotexture.\nEndometrium: Normal thickness for age.\nRight ovary: Normal size, no cyst or mass.\nLeft ovary: Normal size, no cyst or mass.\nCul-de-sac: No free fluid.\nBladder: Normal appearance."],
                    ['title' => 'Impression', 'content' => 'Normal pelvic ultrasound.']
                ]
            ],
            [
                'name' => 'Spine X-Ray (Normal)',
                'modality' => 'X-Ray',
                'content' => "Clinical indication: Back pain\nExam: X-Ray Lumbar Spine\n\nTechnique:\nRadiographs obtained in standard views.\n\nFindings:\nAlignment: Normal.\nVertebral body heights: Maintained.\nIntervertebral disc spaces: Preserved.\nDegenerative changes: None significant.\nSoft tissues: Normal.\n\nImpression:\nNormal lumbar spine radiograph.",
                'sections' => [
                    ['title' => 'Technique', 'content' => 'Radiographs obtained in standard views.'],
                    ['title' => 'Findings', 'content' => "Alignment: Normal.\nVertebral body heights: Maintained.\nIntervertebral disc spaces: Preserved.\nDegenerative changes: None significant.\nSoft tissues: Normal."],
                    ['title' => 'Impression', 'content' => 'Normal lumbar spine radiograph.']
                ]
            ],
            [
                'name' => 'Echocardiography (Normal)',
                'modality' => 'Echocardiography',
                'content' => "Clinical indication: Routine evaluation\nExam: Echocardiography\n\nTechnique:\n2D, M-mode, Doppler, and color Doppler performed.\n\nFindings:\nLeft ventricle: Normal size and systolic function.\nEjection fraction: ~60–65%.\nRight ventricle: Normal size and function.\nLeft atrium: Normal size.\nValves: No stenosis or regurgitation.\nPericardium: No effusion.\nIVC: Normal size and collapsibility.\nPulmonary pressure: Normal.\n\nImpression:\nNormal echocardiographic study.",
                'sections' => [
                    ['title' => 'Technique', 'content' => '2D, M-mode, Doppler, and color Doppler performed.'],
                    ['title' => 'Findings', 'content' => "Left ventricle: Normal size and systolic function.\nEjection fraction: ~60–65%.\nRight ventricle: Normal size and function.\nLeft atrium: Normal size.\nValves: No stenosis or regurgitation.\nPericardium: No effusion.\nIVC: Normal size and collapsibility.\nPulmonary pressure: Normal."],
                    ['title' => 'Impression', 'content' => 'Normal echocardiographic study.']
                ]
            ]
        ];

        foreach ($templates as $t) {
            RadiologyTemplate::firstOrCreate(['name' => $t['name']], $t);
        }
    }
}
