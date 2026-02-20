<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class FormularySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Define the raw list of medications (Merged & Deduplicated)
        $medicines = [
            // A
            'Acebrophylline', 'Aceclofenac', 'Acetazolamide', 'Acetylsalicylic acid', 'Aciclovir', 'Acrivastine',
            'Adalimumab', 'Adrenaline', 'Albuterol', 'Alendronate', 'Alendronic acid', 'Allopurinol', 'Alogliptin',
            'Alpha hydroxy progesterone', 'Alprazolam', 'Aluminium Hydroxide', 'Ambroxol', 'Amikacin',
            'Amino acid solution', 'Aminophylline', 'Amiodarone', 'Amitriptyline', 'Amlodipine', 'Amoxicillin',
            'Amoxycillin + Clavulanic acid', 'Amphotericin', 'Ampicillin', 'Ampicillin + Cloxacillin',
            'Anastrozole', 'Apixaban', 'Aripiprazole', 'Artesunate', 'Asparaginase', 'Aspirin', 'Atenolol',
            'Atorvastatin', 'Atropine', 'Azathioprine', 'Azelastine', 'Azithromycin',
            // B
            'Bacitracin', 'Baclofen', 'Beclometasone', 'Bendroflumethiazide', 'Benzocaine', 'Benzoyl peroxide',
            'Benzydamine', 'Betahistine', 'Betamethasone', 'Bevacizumab', 'Bimatoprost', 'Bisacodyl',
            'Bisoprolol', 'Bleomycin', 'Botox', 'Brinzolamide', 'Bromhexine', 'Budesonide', 'Bumetanide',
            'Buprenorphine', 'Buscopan',
            // C
            'Cabergoline', 'Caffeine citrate', 'Calcipotriol', 'Calcitonin', 'Calcium acetate',
            'Calcium carbonate', 'Calcium citrate', 'Calcium dobesilate', 'Calcium gluconate', 'Candesartan',
            'Carbamazepine', 'Carbimazole', 'Carbocisteine', 'Carbonyl iron', 'Carmellose sodium', 'Carvedilol',
            'Cefadroxyl', 'Cefazolin', 'Cefditoren', 'Cefepime', 'Cefixime', 'Cefoperazone', 'Cefotaxime',
            'Cefpodoxime', 'Cefpodoxime + Clavulanic acid', 'Ceftazidime', 'Ceftriaxone', 'Ceftriaxone + Sulbactam',
            'Cefuroxime', 'Cephalexin', 'Cetirizine', 'Chloramphenicol', 'Chlorhexidine', 'Chlorphenamine',
            'Chlorthiazide', 'Cholecalciferol', 'Chondroitin', 'Ciclesonide', 'Cinnarizine', 'Ciprofloxacin',
            'Citalopram', 'Citric acid', 'Clarithromycin', 'Clindamycin', 'Clobazam', 'Clobetasol', 'Clobetasone',
            'Clomiphene citrate', 'Clonazepam', 'Clonidine', 'Clopidogrel', 'Clotrimazole', 'Co-amoxiclav',
            'Co-beneldopa', 'Co-careldopa', 'Co-codamol', 'Co-dydramol', 'Codeine', 'Colchicine',
            'Colecalciferol', 'Colloids', 'Cotrimoxazole', 'Cyanocobalamin', 'Cyclizine', 'Cyclominol',
            'Cyclophosphamide', 'Cyclosporine', 'Cyproheptadine', 'Cytarabine',
            // D
            'D-Penicillamine', 'Dacarbazine', 'Dapagliflozin', 'Daunorubicin', 'Deferasirox', 'Deflazacort',
            'Deriphylline', 'Desloratadine', 'Dexamethasone', 'Dextran', 'Diacerein', 'Diazepam', 'Diclofenac',
            'Diclofenac + Serratiopeptidase', 'Diethylcarbamazine', 'Digoxin', 'Dihydrocodeine', 'Diltiazem',
            'Dinoprostone', 'Diphenhydramine', 'Diphtheria Antitoxin', 'Dipyridamole', 'Dobutamine', 'Docusate',
            'Domperidone', 'Donepezil', 'Dopamine', 'Doxazosin', 'Doxorubicin', 'Doxycycline', 'Duloxetine',
            'Dydrogestone',
            // E
            'Ebastine', 'Edoxaban', 'Elastocrepe bandage', 'Empagliflozin', 'Enalapril', 'Eplerenone',
            'Ergotamine', 'Erythromycin', 'Erythropoietin', 'Escitalopram', 'Esmolol', 'Esomeprazole',
            'Ethambutol', 'Ethamsylate', 'Etofyline', 'Etoposide', 'Etoricoxib', 'Ezetimibe',
            // F
            'Factor 8', 'Factor 9', 'Febuxostat', 'Felodipine', 'Fenofibrate', 'Fentanyl', 'Ferrous fumarate',
            'Ferrous sulfate', 'Fexofenadine', 'Filgrastim', 'Finasteride', 'Flavoxate', 'Flucloxacillin',
            'Fluconazole', 'Flunarizine', 'Fluoxetine', 'Fluticasone', 'Folic acid', 'Formoterol', 'Furosemide',
            'Fusidic acid', 'Fybogel',
            // G
            'Gabapentin', 'Gaviscon', 'Gentamicin', 'Glibenclamide', 'Gliclazide', 'Glucosamine', 'Glycerol',
            'Glyceryl trinitrate',
            // H
            'Haes steril', 'Haloperidol', 'Heparin', 'Hexastarch', 'Human Insulin', 'Hyaluronic acid',
            'Hydralazine', 'Hydrocortisone', 'Hydroxocobalamin', 'Hydroxychloroquine', 'Hydroxyurea',
            'Hyoscine hydrobromide',
            // I
            'Ibuprofen', 'Ifosfamide', 'Indapamide', 'Indocyanine green', 'Insulin', 'Insulin (Analogues)',
            'Insulin (Lente)', 'Insulin (NPH)', 'Ipratropium', 'Irbesartan', 'Iron sucrose', 'Isoniazid',
            'Isosorbide mononitrate', 'Isotretinoin', 'Isphagulla husk', 'Itraconazole', 'IVIG', 'Ivermectin',
            // K
            'Ketoconazole',
            // L
            'L-Asparaginase', 'L-ornithine', 'Labetalol', 'Lactobacillus', 'Lactulose', 'Lamivudine',
            'Lamotrigine', 'Lansoprazole', 'Latanoprost', 'Lercanidipine', 'Letrozole', 'Leucovorin',
            'Levamisole', 'Levetiracetam', 'Levodopa', 'Levofloxacin', 'Levosalbutamol', 'Levothyroxine',
            'Lidocaine', 'Lignocaine', 'Lignocaine + Nifedipine', 'Linagliptin', 'Linezolid', 'Lisinopril',
            'Lithium', 'Loperamide', 'Loratadine', 'Lorazepam', 'Lornoxicam', 'Losartan', 'Lymecycline',
            // M
            'Macrogol', 'Magnesium sulphate', 'Mebendazole', 'Mebeverine', 'Medical cannabis',
            'Medroxyprogesterone', 'Mefenamic acid', 'Melatonin', 'Memantine', 'Meropenem', 'Mesalazine',
            'Mesna', 'Metaxalone', 'Metformin', 'Methadone', 'Methotrexate', 'Methylphenidate',
            'Methylprednisolone', 'Metoclopramide', 'Metoprolol', 'Metronidazole', 'Midazolam', 'Milrinone',
            'Minocycline', 'Mirabegron', 'Mirtazapine', 'Misoprostol', 'Mometasone', 'Montelukast', 'Morphine',
            'Mycophenolate mofetil',
            // N
            'Nalidixic acid', 'Naproxen', 'Nefopam', 'Nicardipine', 'Nicorandil', 'Nifedipine',
            'Nitrofurantoin', 'Noradrenaline', 'Norethisterone', 'Normal Saline', 'Nortriptyline', 'Nystatin',
            // O
            'Ofloxacin', 'Olanzapine', 'Olopatadine', 'Omeprazole', 'Ondansetron', 'Ormeloxifene', 'Ornidazole',
            'Oxybutynin', 'Oxycodone', 'Oxygen', 'Oxytocin',
            // P
            'Pamidronate', 'Pantoprazole', 'Paradichlorobenzene', 'Paracetamol', 'Paroxetine', 'Penicillin V',
            'Pentazocine', 'Peppermint oil', 'Perindopril', 'Permethrin', 'Pheniramine', 'Phenobarbitone',
            'Phenoxymethylpenicillin', 'Phenylephrine', 'Phenytoin', 'Pioglitazone', 'Piperacillin',
            'Piperazine citrate', 'Piroxicam', 'Polystyrene sulphonate', 'Potassium chloride', 'Povidone iodine',
            'Pravastatin', 'Prazosin', 'Prednisolone', 'Pregabalin', 'Prilocaine', 'Primaquine',
            'Prochlorperazine', 'Progesterone', 'Promethazine', 'Propantheline', 'Propranolol',
            'Propylthiouracil', 'Prostaglandin E1', 'Pseudoephedrine', 'Pyrazinamide',
            // Q
            'Quetiapine',
            // R
            'Rabeprazole', 'Racecadotril', 'Ramipril', 'Ranitidine', 'Rifampicin', 'Rifaximin', 'Risperidone',
            'Rivaroxaban', 'Ropinirole', 'Rosuvastatin', 'Roxithromycin', 'Rupatadine',
            // S
            'Salbutamol', 'Salicylic acid', 'Salmeterol', 'Senna', 'Serratiopeptidase', 'Sertraline',
            'Sevoflurane', 'Sildenafil', 'Simeticone', 'Simvastatin', 'Sitagliptin', 'Sodium chromoglycate',
            'Sodium fluoride', 'Sodium valproate', 'Solifenacin', 'Sotalol', 'Spironolactone', 'Streptomycin',
            'Sulfasalazine', 'Sumatriptan', 'Surfactant',
            // T
            'Tadalafil', 'Tamsulosin', 'Teicoplanin', 'Telmisartan', 'Terazosin', 'Terbinafine', 'Terbutaline',
            'Teriparatide', 'Terlipressin', 'Theophylline', 'Thiamine', 'Thiotropium', 'Thyroxine', 'Tibolone',
            'Ticagrelor', 'Timolol', 'Tinidazole', 'Tiotropium', 'Tolterodine', 'Topiramate', 'Torsemide',
            'Tramadol', 'Tranexamic acid', 'Trastuzumab', 'Trazodone', 'Tretinoin', 'Triamcinolone',
            'Trimethoprim',
            // V
            'Valproic acid', 'Valsartan', 'Vancomycin', 'Varenicline', 'Vaseline', 'Venlafaxine', 'Verapamil',
            'Vinblastine', 'Vitamin A', 'Vitamin B Complex', 'Vitamin D3', 'Vitamin E', 'Voriconazole',
            // W
            'Warfarin', 'Wysolone',
            // X, Y, Z
            'Xylometazoline', 'Zinc sulphate', 'Zolpidem', 'Zopiclone'
        ];

        // 2. Define keywords that usually imply a Controlled Substance
        // Updated to include psychotropics from the new list (e.g., Alprazolam, Midazolam, Pentazocine)
        $controlledKeywords = [
            'Morphine', 'Fentanyl', 'Oxycodone', 'Tramadol', 'Codeine', 'Methadone',
            'Diazepam', 'Lorazepam', 'Clonazepam', 'Alprazolam', 'Midazolam', 'Pentazocine',
            'Phenobarbitone', 'Ketamine', 'Methylphenidate', 'Gabapentin', 'Pregabalin',
            'Zolpidem', 'Zopiclone', 'Buprenorphine', 'Cannabis', 'Clobazam'
        ];

        // Ensure unique list before processing
        $medicines = array_unique($medicines);
        sort($medicines);

        foreach ($medicines as $name) {
            // Check if it's controlled
            $isControlled = false;
            foreach ($controlledKeywords as $keyword) {
                if (str_contains(strtolower($name), strtolower($keyword))) {
                    $isControlled = true;
                    break;
                }
            }

            // Generate a fake price between $2 and $20 for demo purposes
            $cost = rand(200, 2000) / 100; // 2.00 to 20.00
            $price = $cost * 1.5; // 50% Markup

            Service::firstOrCreate(
                ['name' => $name, 'department' => 'Pharmacy'], // Prevent Duplicates
                [
                    'code' => 'DRUG-' . strtoupper(Str::random(6)),
                    'price' => $price,
                    'cost' => $cost,
                    'units' => 'Pack', // Default unit
                    'status' => 'Active',
                    'formulary_status' => 'Formulary',
                    'is_controlled_substance' => $isControlled,
                    'description' => 'Standard formulary medication.'
                ]
            );
        }
    }
}
