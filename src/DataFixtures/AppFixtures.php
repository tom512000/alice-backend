<?php

namespace App\DataFixtures;

use App\Entity\Allergy;
use App\Entity\Appointment;
use App\Entity\Bed;
use App\Entity\Comment;
use App\Entity\Consultation;
use App\Entity\Diagnosis;
use App\Entity\Document;
use App\Entity\Consent;
use App\Entity\Holiday;
use App\Entity\Icd10Code;
use App\Entity\MedicalExam;
use App\Entity\MedicalHistory;
use App\Entity\Medicine;
use App\Entity\Observation;
use App\Entity\Pathology;
use App\Entity\Patient;
use App\Entity\Prescription;
use App\Entity\Room;
use App\Entity\Service;
use App\Entity\Specialty;
use App\Entity\Stay;
use App\Entity\SurgicalOperation;
use App\Entity\Take;
use App\Entity\Treatment;
use App\Entity\TreatPerson;
use App\Entity\User;
use App\Entity\VitalSign;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(private UserPasswordHasherInterface $passwordHasher) {}

    public function load(ObjectManager $manager): void
    {
        // ─── Services ────────────────────────────────────────────────────────────
        $serviceCardiologie = (new Service())->setServiceName('Cardiologie');
        $serviceUrgences    = (new Service())->setServiceName('Urgences');
        $servicePediatrie   = (new Service())->setServiceName('Pédiatrie');
        $serviceChirurgie   = (new Service())->setServiceName('Chirurgie');
        $serviceReanimation = (new Service())->setServiceName('Réanimation');
        foreach ([$serviceCardiologie, $serviceUrgences, $servicePediatrie, $serviceChirurgie, $serviceReanimation] as $s) {
            $manager->persist($s);
        }

        // ─── Specialties ──────────────────────────────────────────────────────────
        $specialtyCardio      = (new Specialty())->setName('Cardiologue');
        $specialtyGeneraliste = (new Specialty())->setName('Médecin Généraliste');
        $specialtyInfirmier   = (new Specialty())->setName('Infirmier');
        $specialtyChirurgien  = (new Specialty())->setName('Chirurgien');
        $specialtyAnesthesio  = (new Specialty())->setName('Anesthésiologiste');
        foreach ([$specialtyCardio, $specialtyGeneraliste, $specialtyInfirmier, $specialtyChirurgien, $specialtyAnesthesio] as $s) {
            $manager->persist($s);
        }

        // ─── Users ────────────────────────────────────────────────────────────────
        $admin = (new User())
            ->setLogin('admin')
            ->setPassword($this->passwordHasher->hashPassword(new User(), 'admin123'))
            ->setRoles(['ROLE_ADMIN'])
            ->setLastname('Admin')->setFirstname('Super')
            ->setGender('M')->setPhone('01 40 00 00 01')->setService($serviceUrgences);
        $manager->persist($admin);

        $doctor1 = (new User())
            ->setLogin('dr.martin')
            ->setPassword($this->passwordHasher->hashPassword(new User(), 'password123'))
            ->setRoles(['ROLE_DOCTOR'])
            ->setLastname('Martin')->setFirstname('Pierre')
            ->setGender('M')->setNumber('RPPS-12345')->setPhone('01 40 00 10 01')
            ->setSpecialty($specialtyCardio)->setService($serviceCardiologie);
        $manager->persist($doctor1);

        $doctor2 = (new User())
            ->setLogin('dr.dubois')
            ->setPassword($this->passwordHasher->hashPassword(new User(), 'password123'))
            ->setRoles(['ROLE_DOCTOR'])
            ->setLastname('Dubois')->setFirstname('Marie')
            ->setGender('F')->setNumber('RPPS-12346')->setPhone('01 40 00 10 02')
            ->setSpecialty($specialtyGeneraliste)->setService($serviceUrgences);
        $manager->persist($doctor2);

        $surgeon = (new User())
            ->setLogin('dr.leroy')
            ->setPassword($this->passwordHasher->hashPassword(new User(), 'password123'))
            ->setRoles(['ROLE_DOCTOR'])
            ->setLastname('Leroy')->setFirstname('Thomas')
            ->setGender('M')->setNumber('RPPS-12347')->setPhone('01 40 00 10 03')
            ->setSpecialty($specialtyChirurgien)->setService($serviceChirurgie);
        $manager->persist($surgeon);

        $anesthesio = (new User())
            ->setLogin('dr.bernard.a')
            ->setPassword($this->passwordHasher->hashPassword(new User(), 'password123'))
            ->setRoles(['ROLE_DOCTOR'])
            ->setLastname('Bernard')->setFirstname('Alain')
            ->setGender('M')->setNumber('RPPS-12348')->setPhone('01 40 00 10 04')
            ->setSpecialty($specialtyAnesthesio)->setService($serviceReanimation);
        $manager->persist($anesthesio);

        $nurse1 = (new User())
            ->setLogin('inf.bernard')
            ->setPassword($this->passwordHasher->hashPassword(new User(), 'password123'))
            ->setRoles(['ROLE_NURSE'])
            ->setLastname('Bernard')->setFirstname('Sophie')
            ->setGender('F')->setPhone('01 40 00 20 01')
            ->setSpecialty($specialtyInfirmier)->setService($servicePediatrie);
        $manager->persist($nurse1);

        // ─── Allergies ────────────────────────────────────────────────────────────
        $allergyPenicilline = (new Allergy())->setName('Pénicilline');
        $allergyArachide    = (new Allergy())->setName('Arachide');
        $allergyLatex       = (new Allergy())->setName('Latex');
        $allergyAspirine    = (new Allergy())->setName('Aspirine');
        $allergyContraste   = (new Allergy())->setName('Produit de contraste iodé');
        foreach ([$allergyPenicilline, $allergyArachide, $allergyLatex, $allergyAspirine, $allergyContraste] as $a) {
            $manager->persist($a);
        }

        // ─── Médicaments ─────────────────────────────────────────────────────────
        // Tableau [name, dci, forme, voie, dosage]
        $medData = [
            // Analgésiques / Antipyrétiques
            ['Doliprane 1000mg',         'Paracétamol',                          'comprimé',                        'orale',                          '1000 mg'],
            ['Doliprane 500mg',          'Paracétamol',                          'comprimé',                        'orale',                          '500 mg'],
            ['Efferalgan 1000mg',        'Paracétamol',                          'comprimé effervescent',           'orale',                          '1000 mg'],
            ['Paracétamol IV 1g/100mL',  'Paracétamol',                          'solution pour perfusion',         'intraveineuse',                  '1000 mg/100 mL'],
            ['Advil 400mg',              'Ibuprofène',                           'comprimé enrobé',                 'orale',                          '400 mg'],
            ['Nurofen 400mg',            'Ibuprofène',                           'comprimé enrobé',                 'orale',                          '400 mg'],
            ['Ibuprofène 200mg',         'Ibuprofène',                           'comprimé',                        'orale',                          '200 mg'],
            ['Aspégic 100mg',            'Acide acétylsalicylique',              'poudre pour solution buvable',    'orale',                          '100 mg'],
            ['Kardégic 75mg',            'Acide acétylsalicylique',              'poudre pour solution buvable',    'orale',                          '75 mg'],
            ['Tramadol 50mg',            'Tramadol',                             'gélule',                          'orale',                          '50 mg'],
            ['Tramadol LP 100mg',        'Tramadol',                             'comprimé à libération prolongée', 'orale',                          '100 mg'],
            ['Codoliprane',              'Paracétamol / Codéine',                'comprimé',                        'orale',                          '400 mg / 20 mg'],
            ['Morphine 10mg/mL',         'Morphine sulfate',                     'solution injectable',             'intraveineuse / sous-cutanée',   '10 mg/mL'],
            ['Morphine LP 30mg',         'Morphine sulfate',                     'gélule à libération prolongée',   'orale',                          '30 mg'],
            ['Oxycodone LP 10mg',        'Oxycodone',                            'comprimé à libération prolongée', 'orale',                          '10 mg'],
            // Antibiotiques
            ['Amoxicilline 500mg',       'Amoxicilline',                         'gélule',                          'orale',                          '500 mg'],
            ['Amoxicilline 1g',          'Amoxicilline',                         'comprimé dispersible',            'orale',                          '1000 mg'],
            ['Augmentin 1g',             'Amoxicilline / Acide clavulanique',    'comprimé',                        'orale',                          '875 mg / 125 mg'],
            ['Augmentin 500mg',          'Amoxicilline / Acide clavulanique',    'comprimé',                        'orale',                          '500 mg / 62,5 mg'],
            ['Azithromycine 250mg',      'Azithromycine',                        'comprimé',                        'orale',                          '250 mg'],
            ['Zithromax 500mg',          'Azithromycine',                        'comprimé',                        'orale',                          '500 mg'],
            ['Ciprofloxacine 500mg',     'Ciprofloxacine',                       'comprimé',                        'orale',                          '500 mg'],
            ['Doxycycline 100mg',        'Doxycycline',                          'gélule',                          'orale',                          '100 mg'],
            ['Ceftriaxone 1g',           'Ceftriaxone',                          'poudre pour solution injectable', 'intraveineuse / intramusculaire', '1000 mg'],
            ['Métronidazole 500mg',      'Métronidazole',                        'comprimé',                        'orale',                          '500 mg'],
            ['Métronidazole 500mg IV',   'Métronidazole',                        'solution pour perfusion',         'intraveineuse',                  '500 mg / 100 mL'],
            ['Vancomycine 500mg',        'Vancomycine',                          'poudre pour solution injectable', 'intraveineuse',                  '500 mg'],
            ['Clindamycine 300mg',       'Clindamycine',                         'gélule',                          'orale',                          '300 mg'],
            ['Pénicilline G 1MUI',       'Benzylpénicilline sodique',            'poudre pour solution injectable', 'intraveineuse / intramusculaire', '1 000 000 UI'],
            ['Gentamicine 80mg/2mL',     'Gentamicine',                          'solution injectable',             'intramusculaire / intraveineuse', '80 mg / 2 mL'],
            // Cardiovasculaires
            ['Métoprolol 50mg',          'Métoprolol',                           'comprimé',                        'orale',                          '50 mg'],
            ['Bisoprolol 5mg',           'Bisoprolol',                           'comprimé',                        'orale',                          '5 mg'],
            ['Bisoprolol 10mg',          'Bisoprolol',                           'comprimé',                        'orale',                          '10 mg'],
            ['Amlodipine 5mg',           'Amlodipine',                           'comprimé',                        'orale',                          '5 mg'],
            ['Amlodipine 10mg',          'Amlodipine',                           'comprimé',                        'orale',                          '10 mg'],
            ['Ramipril 5mg',             'Ramipril',                             'gélule',                          'orale',                          '5 mg'],
            ['Lisinopril 10mg',          'Lisinopril',                           'comprimé',                        'orale',                          '10 mg'],
            ['Valsartan 80mg',           'Valsartan',                            'comprimé',                        'orale',                          '80 mg'],
            ['Atorvastatine 20mg',       'Atorvastatine',                        'comprimé',                        'orale',                          '20 mg'],
            ['Atorvastatine 40mg',       'Atorvastatine',                        'comprimé',                        'orale',                          '40 mg'],
            ['Simvastatine 20mg',        'Simvastatine',                         'comprimé',                        'orale',                          '20 mg'],
            ['Furosémide 40mg',          'Furosémide',                           'comprimé',                        'orale',                          '40 mg'],
            ['Furosémide 20mg/2mL',      'Furosémide',                           'solution injectable',             'intraveineuse / intramusculaire', '20 mg / 2 mL'],
            ['Digoxine 0,25mg',          'Digoxine',                             'comprimé',                        'orale',                          '0,25 mg'],
            ['Nitroglycérine 0,5mg',     'Trinitrine',                           'comprimé sublingual',             'sublinguale',                    '0,5 mg'],
            ['Héparine 5000UI/mL',       'Héparine sodique',                     'solution injectable',             'sous-cutanée / intraveineuse',   '5000 UI/mL'],
            ['Lovenox 40mg',             'Énoxaparine sodique',                  'solution injectable',             'sous-cutanée',                   '40 mg / 0,4 mL'],
            ['Lovenox 60mg',             'Énoxaparine sodique',                  'solution injectable',             'sous-cutanée',                   '60 mg / 0,6 mL'],
            ['Préviscan 20mg',           'Fluindione',                           'comprimé quadrisécable',          'orale',                          '20 mg'],
            ['Xarelto 20mg',             'Rivaroxaban',                          'comprimé',                        'orale',                          '20 mg'],
            ['Eliquis 5mg',              'Apixaban',                             'comprimé',                        'orale',                          '5 mg'],
            // Antidiabétiques
            ['Glucophage 500mg',         'Metformine',                           'comprimé',                        'orale',                          '500 mg'],
            ['Glucophage 1000mg',        'Metformine',                           'comprimé',                        'orale',                          '1000 mg'],
            ['Diamicron 80mg',           'Gliclazide',                           'comprimé',                        'orale',                          '80 mg'],
            ['Lantus 100UI/mL',          'Insuline glargine',                    'solution injectable',             'sous-cutanée',                   '100 UI/mL'],
            ['Novorapid 100UI/mL',       'Insuline asparte',                     'solution injectable',             'sous-cutanée',                   '100 UI/mL'],
            ['Victoza 6mg/mL',           'Liraglutide',                          'solution injectable',             'sous-cutanée',                   '6 mg/mL'],
            // Gastro-entérologie
            ['Oméprazole 20mg',          'Oméprazole',                           'gélule gastrorésistante',         'orale',                          '20 mg'],
            ['Oméprazole 40mg IV',       'Oméprazole',                           'poudre pour solution injectable', 'intraveineuse',                  '40 mg'],
            ['Inexium 40mg',             'Ésoméprazole',                         'comprimé gastrorésistant',        'orale',                          '40 mg'],
            ['Pantoprazole 40mg',        'Pantoprazole',                         'comprimé gastrorésistant',        'orale',                          '40 mg'],
            ['Primpéran 10mg',           'Métoclopramide',                       'comprimé',                        'orale',                          '10 mg'],
            ['Métoclopramide 10mg/2mL',  'Métoclopramide',                       'solution injectable',             'intraveineuse / intramusculaire', '10 mg / 2 mL'],
            ['Smecta 3g',                'Diosmectite',                          'poudre pour suspension buvable',  'orale',                          '3 g / sachet'],
            ['Lopéramide 2mg',           'Lopéramide',                           'gélule',                          'orale',                          '2 mg'],
            ['Duphalac',                 'Lactulose',                            'solution buvable',                'orale',                          '66,5 % (10 g / 15 mL)'],
            // Respiratoire
            ['Ventoline 100µg',          'Salbutamol',                           'aérosol doseur pressurisé',       'inhalée',                        '100 µg / dose'],
            ['Bricanyl 5mg/mL',          'Terbutaline',                          'solution pour nébulisation',      'inhalée / sous-cutanée',         '5 mg/mL'],
            ['Symbicort 400/12µg',       'Budésonide / Formotérol',              'poudre pour inhalation',          'inhalée',                        '400 µg / 12 µg'],
            ['Pulmicort 200µg',          'Budésonide',                           'poudre pour inhalation',          'inhalée',                        '200 µg / dose'],
            ['Spiriva 18µg',             'Tiotropium',                           'poudre pour inhalation',          'inhalée',                        '18 µg'],
            ['Atrovent 20µg',            'Ipratropium',                          'solution pour nébulisation',      'inhalée',                        '20 µg / dose'],
            // Neurologie / Psychiatrie
            ['Zoloft 50mg',              'Sertraline',                           'comprimé',                        'orale',                          '50 mg'],
            ['Prozac 20mg',              'Fluoxétine',                           'gélule',                          'orale',                          '20 mg'],
            ['Valdoxan 25mg',            'Agomélatine',                          'comprimé',                        'orale',                          '25 mg'],
            ['Venlafaxine LP 75mg',      'Venlafaxine',                          'gélule à libération prolongée',   'orale',                          '75 mg'],
            ['Valium 5mg',               'Diazépam',                             'comprimé',                        'orale',                          '5 mg'],
            ['Temesta 1mg',              'Lorazépam',                            'comprimé',                        'orale',                          '1 mg'],
            ['Diazépam 10mg/2mL',        'Diazépam',                             'solution injectable',             'intraveineuse / intramusculaire', '10 mg / 2 mL'],
            ['Keppra 500mg',             'Lévétiracétam',                        'comprimé',                        'orale',                          '500 mg'],
            ['Keppra 500mg IV',          'Lévétiracétam',                        'solution pour perfusion',         'intraveineuse',                  '500 mg / 100 mL'],
            ['Tégrétol 200mg',           'Carbamazépine',                        'comprimé',                        'orale',                          '200 mg'],
            ['Rispéridone 2mg',          'Rispéridone',                          'comprimé',                        'orale',                          '2 mg'],
            ['Haldol 5mg/mL',            'Halopéridol',                          'solution injectable',             'intramusculaire',                '5 mg/mL'],
            // Endocrinologie / Hormones
            ['Levothyrox 100µg',         'Lévothyroxine sodique',                'comprimé',                        'orale',                          '100 µg'],
            ['Levothyrox 50µg',          'Lévothyroxine sodique',                'comprimé',                        'orale',                          '50 µg'],
            ['Solupred 20mg',            'Prednisolone',                         'comprimé orodispersible',         'orale',                          '20 mg'],
            ['Medrol 16mg',              'Méthylprednisolone',                   'comprimé',                        'orale',                          '16 mg'],
            ['Solu-Médrol 40mg',         'Méthylprednisolone',                   'poudre pour solution injectable', 'intraveineuse / intramusculaire', '40 mg'],
            ['Hydrocortisone 20mg',      'Hydrocortisone',                       'comprimé',                        'orale',                          '20 mg'],
            ['Solucortef 100mg',         'Hydrocortisone',                       'poudre pour solution injectable', 'intraveineuse / intramusculaire', '100 mg'],
            // Vitamines / Suppléments
            ['Uvedose 100 000 UI',       'Cholécalciférol (Vitamine D3)',         'solution buvable',                'orale',                          '100 000 UI / ampoule'],
            ['Calcium/Vit D3 500/400',   'Carbonate de calcium / Cholécalciférol','comprimé à croquer',             'orale',                          '500 mg / 400 UI'],
            ['Tardyferon 80mg',          'Sulfate ferreux',                       'comprimé enrobé',                'orale',                          '80 mg Fe²⁺'],
            ['Acide folique 5mg',        'Acide folique',                        'comprimé',                        'orale',                          '5 mg'],
            ['Vitamine B12 1000µg',      'Cyanocobalamine',                      'solution injectable',             'intramusculaire',                '1000 µg / 2 mL'],
            ['Bicarbonate de Na 14‰',    'Bicarbonate de sodium',                'solution pour perfusion',         'intraveineuse',                  '14 g / L'],
            // Anesthésie / Réanimation
            ['Diprivan 10mg/mL',         'Propofol',                             'émulsion pour injection',         'intraveineuse',                  '10 mg/mL'],
            ['Kétamine 50mg/mL',         'Kétamine',                             'solution injectable',             'intraveineuse / intramusculaire', '50 mg/mL'],
            ['Midazolam 1mg/mL',         'Midazolam',                            'solution injectable',             'intraveineuse / intramusculaire', '1 mg/mL'],
            ['Midazolam 5mg/mL',         'Midazolam',                            'solution injectable',             'intraveineuse / intramusculaire', '5 mg/mL'],
            ['Fentanyl 50µg/mL',         'Fentanyl',                             'solution injectable',             'intraveineuse',                  '50 µg/mL'],
            ['Sufentanil 5µg/mL',        'Sufentanil',                           'solution injectable',             'intraveineuse',                  '5 µg/mL'],
            ['Atropine 0,5mg/mL',        'Atropine',                             'solution injectable',             'intraveineuse / intramusculaire', '0,5 mg/mL'],
            ['Adrénaline 1mg/mL',        'Épinéphrine',                          'solution injectable',             'intraveineuse / intramusculaire', '1 mg/mL'],
            ['Noradrénaline 1mg/mL',     'Noradrénaline',                        'solution à diluer pour perfusion','intraveineuse',                  '1 mg/mL'],
            ['Succinylcholine 20mg/mL',  'Suxaméthonium',                        'solution injectable',             'intraveineuse',                  '20 mg/mL'],
            ['Rocuronium 10mg/mL',       'Rocuronium',                           'solution injectable',             'intraveineuse',                  '10 mg/mL'],
            // Anti-infectieux divers
            ['Aciclovir 200mg',          'Aciclovir',                            'comprimé',                        'orale',                          '200 mg'],
            ['Valaciclovir 500mg',       'Valaciclovir',                         'comprimé',                        'orale',                          '500 mg'],
            ['Aciclovir 250mg IV',       'Aciclovir',                            'poudre pour solution injectable', 'intraveineuse',                  '250 mg'],
            ['Tamiflu 75mg',             'Oseltamivir',                          'gélule',                          'orale',                          '75 mg'],
            // Antihistaminiques
            ['Zyrtec 10mg',              'Cétirizine',                           'comprimé',                        'orale',                          '10 mg'],
            ['Aerius 5mg',               'Desloratadine',                        'comprimé',                        'orale',                          '5 mg'],
            ['Polaramine 2mg',           'Dexchlorphéniramine',                  'comprimé',                        'orale',                          '2 mg'],
            // Rhumatologie
            ['Allopurinol 300mg',        'Allopurinol',                          'comprimé',                        'orale',                          '300 mg'],
            ['Colchicine 1mg',           'Colchicine',                           'comprimé',                        'orale',                          '1 mg'],
            ['Méthotrexate 2,5mg',       'Méthotrexate',                         'comprimé',                        'orale',                          '2,5 mg'],
        ];

        /** @var Medicine[] $medicines */
        $medicines = [];
        foreach ($medData as [$name, $dci, $form, $route, $dosage]) {
            $med = (new Medicine())
                ->setName($name)
                ->setDci($dci)
                ->setPharmaceuticalForm($form)
                ->setRouteOfAdministration($route)
                ->setDosage($dosage)
                ->setMarketingStatus('Commercialisé');
            $manager->persist($med);
            $medicines[$name] = $med;
        }

        // ─── Pathologies ──────────────────────────────────────────────────────────
        $pathologyHTA = (new Pathology())
            ->setName('Hypertension artérielle')
            ->setChronicPerDay(1)->setDurationBetweenTakes(24);
        $pathologyDiabete = (new Pathology())
            ->setName('Diabète de type 2')
            ->setChronicPerDay(2)->setDurationBetweenTakes(12);
        $pathologyAngine = (new Pathology())
            ->setName('Angine bactérienne')
            ->setChronicPerDay(3)->setDurationBetweenTakes(8);
        $pathologyIC = (new Pathology())
            ->setName('Insuffisance cardiaque')
            ->setChronicPerDay(2)->setDurationBetweenTakes(12);
        foreach ([$pathologyHTA, $pathologyDiabete, $pathologyAngine, $pathologyIC] as $p) {
            $manager->persist($p);
        }

        // ─── Patients ─────────────────────────────────────────────────────────────
        $patient1 = (new Patient())
            ->setLastname('Dupont')->setFirstname('Jean')->setGender('M')
            ->setBirthdate(new \DateTime('1965-03-12'))
            ->setNss('1650312075234')->setBloodType('A+')
            ->setEmail('jean.dupont@example.com')
            ->setStreet('12 rue de la Paix')->setCity('Paris')->setPostalCode('75001')
            ->setPhoneNumber('0612345678')
            ->setEmergencyContactName('Dupont Martine')->setEmergencyContactPhone('0698765432')
            ->setTreatingDoctor($doctor1)
            ->addAllergy($allergyPenicilline);
        $manager->persist($patient1);

        $patient2 = (new Patient())
            ->setLastname('Lefebvre')->setFirstname('Marie')->setGender('F')
            ->setBirthdate(new \DateTime('1978-07-24'))
            ->setNss('2780724083612')->setBloodType('O-')
            ->setEmail('marie.lefebvre@example.com')
            ->setStreet('34 avenue Victor Hugo')->setCity('Lyon')->setPostalCode('69001')
            ->setPhoneNumber('0623456789')
            ->setTreatingDoctor($doctor2)
            ->addAllergy($allergyLatex);
        $manager->persist($patient2);

        $patient3 = (new Patient())
            ->setLastname('Moreau')->setFirstname('Paul')->setGender('M')
            ->setBirthdate(new \DateTime('1990-11-05'))
            ->setNss('1901105049871')->setBloodType('B+')
            ->setEmail('paul.moreau@example.com')
            ->setStreet('56 boulevard Voltaire')->setCity('Marseille')->setPostalCode('13001')
            ->setPhoneNumber('0634567890');
        $manager->persist($patient3);

        $patient4 = (new Patient())
            ->setLastname('Petit')->setFirstname('Claire')->setGender('F')
            ->setBirthdate(new \DateTime('2002-02-18'))
            ->setNss('2020218091234')->setBloodType('AB+')
            ->setEmail('claire.petit@example.com')
            ->setStreet('78 rue du Commerce')->setCity('Bordeaux')->setPostalCode('33000')
            ->setPhoneNumber('0645678901')
            ->setEmergencyContactName('Petit Robert')->setEmergencyContactPhone('0611223344')
            ->addAllergy($allergyArachide)->addAllergy($allergyLatex);
        $manager->persist($patient4);

        $patient5 = (new Patient())
            ->setLastname('Renard')->setFirstname('Isabelle')->setGender('F')
            ->setBirthdate(new \DateTime('1955-06-30'))
            ->setNss('2550630067891')->setBloodType('A-')
            ->setEmail('isabelle.renard@example.com')
            ->setStreet('9 rue des Lilas')->setCity('Toulouse')->setPostalCode('31000')
            ->setPhoneNumber('0656789012')
            ->setTreatingDoctor($doctor1)
            ->addAllergy($allergyContraste);
        $manager->persist($patient5);

        $manager->flush();

        // ─── Consultations ────────────────────────────────────────────────────────
        $consult1 = (new Consultation())
            ->setConsultationDate(new \DateTime('2026-01-15 09:30:00'))
            ->setPatient($patient1)->setUser($doctor1)
            ->setDetails('Douleurs thoraciques. ECG réalisé, résultats dans les normes. TA : 155/95.')
            ->setRecommendations('Surveillance tensionnelle quotidienne. Introduction Bisoprolol 5mg.')
            ->setPrice('45.00');
        $manager->persist($consult1);

        $consult2 = (new Consultation())
            ->setConsultationDate(new \DateTime('2026-02-03 14:00:00'))
            ->setPatient($patient2)->setUser($doctor2)
            ->setDetails('Suivi diabète. HbA1c à 7,2%. Bonne compliance thérapeutique.')
            ->setRecommendations('Continuer Glucophage 1000mg. Bilan annuel.')
            ->setPrice('25.00');
        $manager->persist($consult2);

        $consult3 = (new Consultation())
            ->setConsultationDate(new \DateTime('2026-03-10 10:00:00'))
            ->setPatient($patient4)->setUser($doctor2)
            ->setDetails('Angine bactérienne confirmée par test rapide à streptocoque.')
            ->setRecommendations('Azithromycine 500mg (allergie Pénicillines). Repos 3 jours.')
            ->setPrice('25.00');
        $manager->persist($consult3);

        $consult4 = (new Consultation())
            ->setConsultationDate(new \DateTime('2026-04-22 11:30:00'))
            ->setPatient($patient5)->setUser($doctor1)
            ->setDetails('Suivi insuffisance cardiaque. Œdèmes des membres inférieurs. FC 88 bpm.')
            ->setRecommendations('Majoration Furosémide 40mg → 80mg. Pesée quotidienne.')
            ->setPrice('45.00');
        $manager->persist($consult4);

        $manager->flush();

        // ─── Traitements ──────────────────────────────────────────────────────────
        $treatment1 = (new Treatment())
            ->setName('Traitement HTA — bêtabloquant')
            ->setNumberOfIntakes(1)
            ->setPosology('1 comprimé le matin au lever')
            ->addMedicine($medicines['Bisoprolol 5mg'])
            ->addPathology($pathologyHTA);
        $manager->persist($treatment1);

        $treatment2 = (new Treatment())
            ->setName('Antibiothérapie angine — macrolide')
            ->setNumberOfIntakes(1)
            ->setPosology('1 comprimé par jour pendant 5 jours')
            ->addMedicine($medicines['Zithromax 500mg'])
            ->addPathology($pathologyAngine);
        $manager->persist($treatment2);

        $treatment3 = (new Treatment())
            ->setName('Traitement diabète — biguanide')
            ->setNumberOfIntakes(2)
            ->setPosology('1 comprimé matin et soir au cours des repas')
            ->addMedicine($medicines['Glucophage 1000mg'])
            ->addPathology($pathologyDiabete);
        $manager->persist($treatment3);

        $treatment4 = (new Treatment())
            ->setName('Traitement IC — diurétique')
            ->setNumberOfIntakes(1)
            ->setPosology('1 comprimé le matin')
            ->addMedicine($medicines['Furosémide 40mg'])
            ->addMedicine($medicines['Bisoprolol 5mg'])
            ->addPathology($pathologyIC);
        $manager->persist($treatment4);

        $treatment5 = (new Treatment())
            ->setName('Analgésie palier 1')
            ->setNumberOfIntakes(3)
            ->setPosology('1 comprimé toutes les 6 à 8 heures si douleur — max 4g/24h')
            ->addMedicine($medicines['Doliprane 1000mg']);
        $manager->persist($treatment5);

        $manager->flush();

        // ─── Prescriptions ────────────────────────────────────────────────────────
        $prescription1 = (new Prescription())
            ->setNumber('ORD-2026-001')
            ->setConsultation($consult1)->setUser($doctor1)
            ->addTreatment($treatment1)
            ->addTreatment($treatment5);
        $manager->persist($prescription1);

        $prescription2 = (new Prescription())
            ->setNumber('ORD-2026-002')
            ->setConsultation($consult3)->setUser($doctor2)
            ->addTreatment($treatment2);
        $manager->persist($prescription2);

        $prescription3 = (new Prescription())
            ->setNumber('ORD-2026-003')
            ->setConsultation($consult2)->setUser($doctor2)
            ->addTreatment($treatment3);
        $manager->persist($prescription3);

        $prescription4 = (new Prescription())
            ->setNumber('ORD-2026-004')
            ->setConsultation($consult4)->setUser($doctor1)
            ->addTreatment($treatment4);
        $manager->persist($prescription4);

        // ─── Séjours ──────────────────────────────────────────────────────────────
        $stay1 = (new Stay())
            ->setStartDate(new \DateTime('2026-01-20'))
            ->setEndDate(new \DateTime('2026-01-25'))
            ->setRoom('Cardio-12')
            ->setPatient($patient1)->setService($serviceCardiologie)
            ->setObservation('Surveillance post-crise. Monitoring cardiaque continu.');
        $manager->persist($stay1);

        $stay2 = (new Stay())
            ->setStartDate(new \DateTime('2026-03-15'))
            ->setPatient($patient3)->setService($serviceUrgences)
            ->setRoom('Urgences-5');
        $manager->persist($stay2);

        $stay3 = (new Stay())
            ->setStartDate(new \DateTime('2026-05-10'))
            ->setEndDate(new \DateTime('2026-05-17'))
            ->setRoom('Chir-8')
            ->setPatient($patient5)->setService($serviceChirurgie)
            ->setObservation('Hospitalisation pour cholécystectomie laparoscopique.');
        $manager->persist($stay3);

        $manager->flush();

        // ─── Chambres & lits (plan visuel) ───────────────────────────────────────
        // Position/taille de départ pour peupler le plan ; l'admin les réarrange
        // ensuite librement en glisser-déposer depuis l'éditeur visuel.
        $roomData = [
            // [nom, service, x, y, largeur, hauteur, [libellés des lits]]
            ['Cardio-11', $serviceCardiologie, 20, 20, 160, 110, ['1', '2']],
            ['Cardio-12', $serviceCardiologie, 200, 20, 160, 110, ['1', '2']],
            ['Cardio-13', $serviceCardiologie, 380, 20, 140, 110, ['1']],
            ['Urgences-5', $serviceUrgences, 20, 20, 140, 110, ['1']],
            ['Urgences-6', $serviceUrgences, 180, 20, 160, 110, ['1', '2']],
            ['Urgences-7', $serviceUrgences, 360, 20, 160, 110, ['1', '2']],
            ['Chir-8', $serviceChirurgie, 20, 20, 140, 110, ['1']],
            ['Chir-9', $serviceChirurgie, 180, 20, 160, 110, ['1', '2']],
            ['Pédiatrie-1', $servicePediatrie, 20, 20, 160, 110, ['1', '2']],
            ['Pédiatrie-2', $servicePediatrie, 200, 20, 160, 110, ['1', '2']],
            ['Réa-1', $serviceReanimation, 20, 20, 140, 110, ['1']],
            ['Réa-2', $serviceReanimation, 180, 20, 140, 110, ['1']],
        ];

        /** @var array<string, Bed> $beds indexé "NomChambre/libellé" */
        $beds = [];
        foreach ($roomData as [$roomName, $roomService, $roomX, $roomY, $roomW, $roomH, $bedLabels]) {
            $room = (new Room())
                ->setName($roomName)->setService($roomService)
                ->setPositionX($roomX)->setPositionY($roomY)
                ->setWidth($roomW)->setHeight($roomH);
            $manager->persist($room);

            foreach ($bedLabels as $bedLabel) {
                $bed = (new Bed())->setLabel($bedLabel)->setRoom($room);
                $manager->persist($bed);
                $beds["$roomName/$bedLabel"] = $bed;
            }
        }

        // Séjour déjà en cours (stay2, Urgences-5) rattaché à son lit → occupé sur le plan.
        $stay2->setBed($beds['Urgences-5/1']);

        // Séjours supplémentaires (dates relatives à "aujourd'hui") pour peupler le
        // plan avec les 3 statuts : occupé, réservé (départ futur), libre (le reste).
        $today = new \DateTime('today');

        $bedStay1 = (new Stay())
            ->setStartDate((clone $today)->modify('-3 days'))
            ->setPatient($patient5)->setService($serviceCardiologie)
            ->setBed($beds['Cardio-11/1'])
            ->setObservation('Surveillance cardiologique rapprochée.');
        $manager->persist($bedStay1);

        $bedStay2 = (new Stay())
            ->setStartDate((clone $today)->modify('+2 days'))
            ->setPatient($patient2)->setService($serviceChirurgie)
            ->setBed($beds['Chir-9/1'])
            ->setObservation('Admission programmée — bilan préopératoire.');
        $manager->persist($bedStay2);

        $bedStay3 = (new Stay())
            ->setStartDate((clone $today)->modify('-1 days'))
            ->setPatient($patient4)->setService($servicePediatrie)
            ->setBed($beds['Pédiatrie-1/1'])
            ->setObservation('Surveillance post-angine.');
        $manager->persist($bedStay3);

        $manager->flush();

        // ─── Observations ─────────────────────────────────────────────────────────
        $obs1 = (new Observation())
            ->setObservationDate(new \DateTime('2026-01-21 08:00:00'))
            ->setNote('TA : 130/85. Patient reposé. FC : 68 bpm. Traitement bien toléré.')
            ->setStay($stay1)->setUser($nurse1);
        $manager->persist($obs1);

        $obs2 = (new Observation())
            ->setObservationDate(new \DateTime('2026-01-22 08:00:00'))
            ->setNote('Légère amélioration. FC : 72 bpm. Légère dyspnée d\'effort résiduelle.')
            ->setStay($stay1)->setUser($nurse1);
        $manager->persist($obs2);

        $obs3 = (new Observation())
            ->setObservationDate(new \DateTime('2026-05-12 07:30:00'))
            ->setNote('J+2 post-opératoire. Cicatrice propre. Transit repris. Légère douleur EVA 3/10.')
            ->setStay($stay3)->setUser($nurse1);
        $manager->persist($obs3);

        // ─── Rendez-vous ──────────────────────────────────────────────────────────
        // Dates relatives à "maintenant" (et non figées en 2026) pour que le planning
        // soit toujours peuplé autour de la semaine en cours, quel que soit le jour où
        // `make db-reset` est exécuté.
        $today = new \DateTime('today');

        // [décalage en jours, 'HH:MM', patient, médecin, durée (min), motif, statut, notes]
        $apptData = [
            // ── Semaines passées (statuts définitifs) ──
            [-18, '09:00', $patient1, $doctor1, 30, 'Consultation de suivi cardiologique', 'completed', null],
            [-17, '11:00', $patient3, $doctor2, 20, 'Renouvellement de traitement', 'completed', null],
            [-16, '15:00', $patient2, $doctor2, 20, 'Suivi diabète', 'completed', null],
            [-15, '10:00', $patient4, $doctor2, 25, 'Consultation générale', 'cancelled', null],
            [-14, '09:30', $patient5, $doctor1, 45, 'Consultation cardiologique de contrôle', 'completed', null],
            [-13, '14:00', $patient1, $doctor1, 30, 'Renouvellement ordonnance', 'completed', null],
            [-11, '16:00', $patient3, $doctor2, 20, 'Douleurs abdominales', 'completed', null],
            [-10, '11:30', $patient2, $doctor2, 20, 'Suivi diabète', 'no_show', null],
            [-9, '09:00', $patient5, $doctor1, 30, 'Contrôle post-opératoire', 'completed', null],
            [-8, '15:30', $patient4, $doctor2, 20, 'Vaccination', 'completed', null],
            [-7, '10:00', $patient1, $doctor1, 30, 'Bilan cardiologique annuel', 'completed', null],
            [-6, '14:30', $patient3, $doctor2, 25, 'Consultation générale', 'completed', null],
            [-5, '14:00', $patient3, $surgeon, 30, 'Consultation pré-opératoire — suivi appendicectomie', 'completed', null],
            [-4, '09:00', $patient2, $doctor2, 20, 'Renouvellement ordonnance Glucophage', 'completed', null],
            [-3, '11:00', $patient5, $doctor1, 30, 'Suivi insuffisance cardiaque', 'completed', null],
            [-2, '16:00', $patient4, $doctor2, 20, 'Consultation générale', 'cancelled', null],
            [-1, '09:30', $patient1, $doctor1, 30, 'Contrôle tensionnel', 'completed', null],

            // ── Aujourd'hui et cette semaine ──
            [0, '09:00', $patient3, $doctor2, 20, 'Consultation générale', 'completed', null],
            [0, '14:00', $patient2, $doctor2, 20, 'Suivi diabète', 'scheduled', null],
            [0, '16:30', $patient5, $doctor1, 30, 'Suivi insuffisance cardiaque', 'scheduled', null],
            [1, '09:00', $patient1, $doctor1, 30, 'Bilan cardiologique de suivi', 'scheduled', null],
            [1, '11:00', $patient4, $doctor2, 20, 'Renouvellement ordonnance', 'scheduled', null],
            [1, '15:00', $patient3, $doctor2, 25, 'Consultation générale', 'scheduled', null],
            [2, '10:00', $patient2, $doctor2, 20, 'Suivi diabète', 'scheduled', null],
            [2, '14:30', $patient5, $doctor1, 45, 'Consultation cardiologique', 'scheduled', null],
            [3, '09:30', $patient1, $doctor1, 30, 'Renouvellement ordonnance', 'scheduled', null],
            [3, '11:00', $patient4, $doctor2, 20, 'Consultation générale', 'scheduled', null],
            [3, '16:00', $patient3, $doctor2, 20, 'Suivi post-consultation', 'scheduled', null],
            [4, '09:00', $patient5, $doctor1, 30, 'Consultation post-opératoire — suivi IC', 'scheduled', null],
            [4, '14:00', $patient2, $doctor2, 20, 'Renouvellement ordonnance Glucophage', 'scheduled', null],
            [5, '10:00', $patient4, $surgeon, 30, 'Consultation pré-opératoire — hernie inguinale', 'scheduled', null],

            // ── Semaines suivantes ──
            [7, '09:00', $patient1, $doctor1, 30, 'Bilan cardiologique de suivi', 'scheduled', null],
            [7, '11:00', $patient3, $doctor2, 20, 'Consultation générale', 'scheduled', null],
            [8, '10:00', $patient4, $doctor2, 25, 'Renouvellement ordonnance', 'scheduled', null],
            [9, '15:00', $patient5, $doctor1, 45, 'Suivi insuffisance cardiaque', 'scheduled', null],
            [10, '09:30', $patient2, $doctor2, 20, 'Suivi diabète', 'scheduled', null],
            [11, '11:00', $patient1, $doctor1, 30, 'Contrôle tensionnel', 'scheduled', null],
            [14, '09:00', $patient3, $doctor2, 20, 'Consultation générale', 'scheduled', null],
            [14, '14:00', $patient5, $doctor1, 30, 'Suivi cardiologique', 'scheduled', null],
            [16, '10:00', $patient4, $doctor2, 20, 'Renouvellement ordonnance', 'scheduled', null],
            [18, '09:00', $patient1, $doctor1, 30, 'Bilan cardiologique de suivi', 'scheduled', null],
            [21, '11:00', $patient2, $doctor2, 20, 'Suivi diabète', 'scheduled', null],
        ];

        foreach ($apptData as [$dayOffset, $time, $apptPatient, $apptDoctor, $duration, $reason, $status, $notes]) {
            [$hour, $minute] = explode(':', $time);
            $scheduledAt = (clone $today)->modify(sprintf('%+d days', $dayOffset))->setTime((int) $hour, (int) $minute);

            $appt = (new Appointment())
                ->setPatient($apptPatient)->setDoctor($apptDoctor)
                ->setScheduledAt($scheduledAt)
                ->setDurationMinutes($duration)->setReason($reason)
                ->setStatus($status);
            if ($notes) {
                $appt->setNotes($notes);
            }
            $manager->persist($appt);
        }

        // ─── Examens médicaux ─────────────────────────────────────────────────────
        $exam1 = (new MedicalExam())
            ->setPatient($patient1)->setPrescribedBy($doctor1)
            ->setType('ecg')
            ->setRequestDate(new \DateTime('2026-01-15'))
            ->setResultDate(new \DateTime('2026-01-15'))
            ->setDescription('ECG de repos 12 dérivations')
            ->setResults('Rythme sinusal régulier. Pas d\'anomalie de repolarisation. FC : 78 bpm.')
            ->setConsultation($consult1);
        $manager->persist($exam1);

        $exam2 = (new MedicalExam())
            ->setPatient($patient3)->setPrescribedBy($doctor2)
            ->setType('blood_test')
            ->setRequestDate(new \DateTime('2026-05-20'))
            ->setDescription('NFS, bilan lipidique, glycémie à jeun, HbA1c, ionogramme');
        $manager->persist($exam2);

        $exam3 = (new MedicalExam())
            ->setPatient($patient5)->setPrescribedBy($doctor1)
            ->setType('imaging')
            ->setRequestDate(new \DateTime('2026-04-20'))
            ->setResultDate(new \DateTime('2026-04-25'))
            ->setDescription('Échographie abdominale — vésicule biliaire')
            ->setResults('Lithiase vésiculaire multiple. Plus grosse à 18mm. Pas de dilatation des voies biliaires.')
            ->setConsultation($consult4);
        $manager->persist($exam3);

        $exam4 = (new MedicalExam())
            ->setPatient($patient2)->setPrescribedBy($doctor2)
            ->setType('blood_test')
            ->setRequestDate(new \DateTime('2026-02-03'))
            ->setResultDate(new \DateTime('2026-02-05'))
            ->setDescription('Bilan diabétologique trimestriel')
            ->setResults('HbA1c 7,2%. Glycémie à jeun 1,28 g/L. Créatinine 82 µmol/L. DFG > 60.')
            ->setConsultation($consult2);
        $manager->persist($exam4);

        $manager->flush();

        // ─── Antécédents médicaux ─────────────────────────────────────────────────
        $history1 = (new MedicalHistory())
            ->setPatient($patient1)->setRecordedBy($doctor1)
            ->setType('medical')
            ->setDescription('Hypertension artérielle essentielle traitée depuis 2018')
            ->setDiagnosisYear(2018)->setIsActive(true);
        $manager->persist($history1);

        $history2 = (new MedicalHistory())
            ->setPatient($patient1)->setRecordedBy($doctor1)
            ->setType('surgical')
            ->setDescription('Appendicectomie en 1995')
            ->setDiagnosisYear(1995)->setIsActive(false);
        $manager->persist($history2);

        $history3 = (new MedicalHistory())
            ->setPatient($patient2)->setRecordedBy($doctor2)
            ->setType('medical')
            ->setDescription('Diabète de type 2 diagnostiqué en 2015, traité par Metformine')
            ->setDiagnosisYear(2015)->setIsActive(true);
        $manager->persist($history3);

        $history4 = (new MedicalHistory())
            ->setPatient($patient2)->setRecordedBy($doctor2)
            ->setType('family')
            ->setDescription('Père : diabète de type 2. Mère : HTA. Antécédents cardiovasculaires familiaux.')
            ->setIsActive(true);
        $manager->persist($history4);

        $history5 = (new MedicalHistory())
            ->setPatient($patient5)->setRecordedBy($doctor1)
            ->setType('medical')
            ->setDescription('Insuffisance cardiaque systolique (FEVG 40%) depuis 2020')
            ->setDiagnosisYear(2020)->setIsActive(true);
        $manager->persist($history5);

        $history6 = (new MedicalHistory())
            ->setPatient($patient5)->setRecordedBy($doctor1)
            ->setType('surgical')
            ->setDescription('Cholécystectomie laparoscopique — mai 2026')
            ->setDiagnosisYear(2026)->setIsActive(true);
        $manager->persist($history6);

        // ─── Diagnostics ──────────────────────────────────────────────────────────
        $diagnosis1 = (new Diagnosis())
            ->setPatient($patient1)->setPhysician($doctor1)
            ->setConsultation($consult1)
            ->setIcd10Code('I10')->setLabel('Hypertension artérielle essentielle')
            ->setType('principal')->setCertainty('confirmed')
            ->setDiagnosedAt(new \DateTime('2026-01-15'));
        $manager->persist($diagnosis1);

        $diagnosis2 = (new Diagnosis())
            ->setPatient($patient2)->setPhysician($doctor2)
            ->setConsultation($consult2)
            ->setIcd10Code('E11')->setLabel('Diabète de type 2, équilibré')
            ->setType('principal')->setCertainty('confirmed')
            ->setDiagnosedAt(new \DateTime('2026-02-03'));
        $manager->persist($diagnosis2);

        $diagnosis3 = (new Diagnosis())
            ->setPatient($patient4)->setPhysician($doctor2)
            ->setConsultation($consult3)
            ->setIcd10Code('J03.0')->setLabel('Amygdalite streptococcique aiguë')
            ->setType('principal')->setCertainty('confirmed')
            ->setDiagnosedAt(new \DateTime('2026-03-10'));
        $manager->persist($diagnosis3);

        $diagnosis4 = (new Diagnosis())
            ->setPatient($patient5)->setPhysician($doctor1)
            ->setConsultation($consult4)->setStay($stay3)
            ->setIcd10Code('I50.0')->setLabel('Insuffisance cardiaque congestive')
            ->setType('principal')->setCertainty('confirmed')
            ->setDiagnosedAt(new \DateTime('2026-04-22'));
        $manager->persist($diagnosis4);

        $diagnosis5 = (new Diagnosis())
            ->setPatient($patient5)->setPhysician($surgeon)
            ->setStay($stay3)
            ->setIcd10Code('K80.2')->setLabel('Cholécystolithiase — lithiase vésiculaire')
            ->setType('associated')->setCertainty('confirmed')
            ->setDiagnosedAt(new \DateTime('2026-05-10'));
        $manager->persist($diagnosis5);

        $manager->flush();

        // ─── Constantes vitales ───────────────────────────────────────────────────
        $vs1 = (new VitalSign())
            ->setPatient($patient1)->setStay($stay1)->setRecordedBy($nurse1)
            ->setRecordedAt(new \DateTime('2026-01-21 07:00:00'))
            ->setTemperature('36.8')->setSystolicBp(142)->setDiastolicBp(88)
            ->setHeartRate(74)->setOxygenSaturation('97.0')
            ->setRespiratoryRate(16)->setWeight('82.5')->setHeight('175.0')
            ->setPainScore(2);
        $manager->persist($vs1);

        $vs2 = (new VitalSign())
            ->setPatient($patient1)->setStay($stay1)->setRecordedBy($nurse1)
            ->setRecordedAt(new \DateTime('2026-01-22 07:00:00'))
            ->setTemperature('36.6')->setSystolicBp(135)->setDiastolicBp(82)
            ->setHeartRate(70)->setOxygenSaturation('98.0')
            ->setRespiratoryRate(15)->setPainScore(1);
        $manager->persist($vs2);

        $vs3 = (new VitalSign())
            ->setPatient($patient5)->setStay($stay3)->setRecordedBy($nurse1)
            ->setRecordedAt(new \DateTime('2026-05-11 08:00:00'))
            ->setTemperature('37.2')->setSystolicBp(118)->setDiastolicBp(72)
            ->setHeartRate(82)->setOxygenSaturation('96.0')
            ->setRespiratoryRate(18)->setWeight('71.0')->setHeight('162.0')
            ->setPainScore(3)->setNotes('J+1 post-op. Douleur au site opératoire. EVA 3/10.');
        $manager->persist($vs3);

        $vs4 = (new VitalSign())
            ->setPatient($patient5)->setStay($stay3)->setRecordedBy($nurse1)
            ->setRecordedAt(new \DateTime('2026-05-13 08:00:00'))
            ->setTemperature('36.9')->setSystolicBp(122)->setDiastolicBp(74)
            ->setHeartRate(78)->setOxygenSaturation('97.5')
            ->setRespiratoryRate(16)->setPainScore(1);
        $manager->persist($vs4);

        // ─── Interventions chirurgicales ──────────────────────────────────────────
        $op1 = (new SurgicalOperation())
            ->setPatient($patient5)->setStay($stay3)
            ->setLeadSurgeon($surgeon)->setAnesthesiologist($anesthesio)
            ->setOperationType('Cholécystectomie laparoscopique')
            ->setStatus('performed')
            ->setScheduledAt(new \DateTime('2026-05-11 08:00:00'))
            ->setPerformedAt(new \DateTime('2026-05-11 08:30:00'))
            ->setDurationMinutes(55)
            ->setOperatingRoom('Bloc-3')
            ->setAnesthesiaType('générale')
            ->setCcamCode('HHFA016')
            ->setPreoperativeNotes('Bilan préopératoire complet. ECG normal. Anesthésie générale programmée. Allergie produit de contraste notée.')
            ->setOperativeReport('Abord laparoscopique en 4 trocarts. Vésicule biliaire lithiasique retirée. Pas de conversion. Hémostase soigneuse. Fermeture plan par plan.')
            ->setComplications(null);
        $manager->persist($op1);

        $op2 = (new SurgicalOperation())
            ->setPatient($patient3)->setStay($stay2)
            ->setLeadSurgeon($surgeon)->setAnesthesiologist($anesthesio)
            ->setOperationType('Appendicectomie laparoscopique')
            ->setStatus('performed')
            ->setScheduledAt(new \DateTime('2026-03-15 14:00:00'))
            ->setPerformedAt(new \DateTime('2026-03-15 14:15:00'))
            ->setDurationMinutes(40)
            ->setOperatingRoom('Bloc-1')
            ->setAnesthesiaType('générale')
            ->setCcamCode('HHFA004')
            ->setOperativeReport('Appendicite phlegmoneuse. Appendicectomie laparoscopique sans complication. Antibioprophylaxie per-opératoire.');
        $manager->persist($op2);

        $manager->flush();

        // ─── Commentaires ─────────────────────────────────────────────────────────
        $comment1 = (new Comment())
            ->setPatient($patient1)->setConsultation($consult1)->setAuthor($doctor1)
            ->setWrittenAt(new \DateTime('2026-01-15 10:00:00'))
            ->setContent('Patient coopératif. Observance thérapeutique à surveiller. Réévaluation dans 3 mois.');
        $manager->persist($comment1);

        $comment2 = (new Comment())
            ->setPatient($patient2)->setConsultation($consult2)->setAuthor($doctor2)
            ->setWrittenAt(new \DateTime('2026-02-03 14:45:00'))
            ->setContent('HbA1c stable. Patient bien équilibré. Continuer le traitement actuel sans modification.');
        $manager->persist($comment2);

        $comment3 = (new Comment())
            ->setPatient($patient5)->setConsultation($consult4)->setAuthor($doctor1)
            ->setWrittenAt(new \DateTime('2026-04-22 12:00:00'))
            ->setContent('Décompensation cardiaque modérée. Indication chirurgicale posée pour la cholécystite. Coordination avec chirurgie.');
        $manager->persist($comment3);

        // ─── Documents ────────────────────────────────────────────────────────────
        $doc1 = (new Document())
            ->setType('report')->setTitle('Compte-rendu ECG — Jean Dupont')
            ->setPatient($patient1)->setUploadedBy($doctor1)
            ->setUploadedAt(new \DateTime('2026-01-15'))
            ->setOriginalName('ecg_dupont_20260115.pdf')
            ->setMimeType('application/pdf')
            ->setFilePath('uploads/documents/ecg_dupont_20260115.pdf');
        $manager->persist($doc1);

        $doc2 = (new Document())
            ->setType('analysis')->setTitle('Bilan biologique — Marie Lefebvre')
            ->setPatient($patient2)->setUploadedBy($doctor2)
            ->setUploadedAt(new \DateTime('2026-02-05'))
            ->setOriginalName('bilan_lefebvre_20260205.pdf')
            ->setMimeType('application/pdf')
            ->setFilePath('uploads/documents/bilan_lefebvre_20260205.pdf');
        $manager->persist($doc2);

        $doc3 = (new Document())
            ->setType('imaging')->setTitle('Compte-rendu échographie abdominale — Isabelle Renard')
            ->setPatient($patient5)->setUploadedBy($doctor1)
            ->setUploadedAt(new \DateTime('2026-04-25'))
            ->setOriginalName('echo_renard_20260425.pdf')
            ->setMimeType('application/pdf')
            ->setFilePath('uploads/documents/echo_renard_20260425.pdf');
        $manager->persist($doc3);

        $doc4 = (new Document())
            ->setType('report')->setTitle('Compte-rendu opératoire — Cholécystectomie')
            ->setPatient($patient5)->setUploadedBy($surgeon)
            ->setUploadedAt(new \DateTime('2026-05-11'))
            ->setOriginalName('cr_op_renard_20260511.pdf')
            ->setMimeType('application/pdf')
            ->setFilePath('uploads/documents/cr_op_renard_20260511.pdf');
        $manager->persist($doc4);

        // ─── Congés ───────────────────────────────────────────────────────────────
        $holiday1 = (new Holiday())
            ->setUser($doctor1)
            ->setStartDate(new \DateTime('2026-07-15'))
            ->setEndDate(new \DateTime('2026-07-31'))
            ->setStatus('approved');
        $manager->persist($holiday1);

        $holiday2 = (new Holiday())
            ->setUser($nurse1)
            ->setStartDate(new \DateTime('2026-08-01'))
            ->setEndDate(new \DateTime('2026-08-15'))
            ->setStatus('pending');
        $manager->persist($holiday2);

        $holiday3 = (new Holiday())
            ->setUser($doctor2)
            ->setStartDate(new \DateTime('2026-06-20'))
            ->setEndDate(new \DateTime('2026-06-27'))
            ->setStatus('approved');
        $manager->persist($holiday3);

        // ─── Prises de traitement ─────────────────────────────────────────────────
        $take1 = (new Take())
            ->setTreatment($treatment1)
            ->setDatetime(new \DateTime('2026-01-22 08:00:00'));
        $manager->persist($take1);

        $take2 = (new Take())
            ->setTreatment($treatment1)
            ->setDatetime(new \DateTime('2026-01-23 08:00:00'));
        $manager->persist($take2);

        $take3 = (new Take())
            ->setTreatment($treatment2)
            ->setDatetime(new \DateTime('2026-03-11 09:00:00'));
        $manager->persist($take3);

        $take4 = (new Take())
            ->setTreatment($treatment3)
            ->setDatetime(new \DateTime('2026-02-04 08:00:00'));
        $manager->persist($take4);

        $take5 = (new Take())
            ->setTreatment($treatment3)
            ->setDatetime(new \DateTime('2026-02-04 20:00:00'));
        $manager->persist($take5);

        // ─── Personnes de confiance ───────────────────────────────────────────────
        $treatPerson1 = (new TreatPerson())
            ->setPatient($patient1)
            ->setLastName('Dupont')->setFirstName('Martine')
            ->setRelationship('Épouse')
            ->setPhone('0698765432')
            ->setPersonNumber('TP-001')
            ->setInitialDate(new \DateTime('2020-01-01'));
        $manager->persist($treatPerson1);

        $treatPerson2 = (new TreatPerson())
            ->setPatient($patient4)
            ->setLastName('Petit')->setFirstName('Robert')
            ->setRelationship('Père')
            ->setPhone('0611223344')
            ->setPersonNumber('TP-002')
            ->setInitialDate(new \DateTime('2022-06-15'));
        $manager->persist($treatPerson2);

        $treatPerson3 = (new TreatPerson())
            ->setPatient($patient5)
            ->setLastName('Renard')->setFirstName('Michel')
            ->setRelationship('Conjoint')
            ->setPhone('0667890123')
            ->setPersonNumber('TP-003')
            ->setInitialDate(new \DateTime('2019-03-10'));
        $manager->persist($treatPerson3);

        $treatPerson4 = (new TreatPerson())
            ->setPatient($patient2)
            ->setLastName('Lefebvre')->setFirstName('Paul')
            ->setRelationship('Frère')
            ->setPhone('0634567891')
            ->setPersonNumber('TP-004')
            ->setInitialDate(new \DateTime('2021-09-01'));
        $manager->persist($treatPerson4);

        // ─── Référentiel CIM-10 (ICD-10) ─────────────────────────────────────────
        // Seedé ici (et pas seulement dans la migration) car `db-reset` recharge les
        // fixtures avec purge : sans ce bloc, le référentiel serait vidé après reset.
        $icd10 = [
            ['E11.9', 'Diabète sucré de type 2, sans complication', 'IV — Endocrinien/métabolique'],
            ['E10.9', 'Diabète sucré de type 1, sans complication', 'IV — Endocrinien/métabolique'],
            ['E66.9', 'Obésité, sans précision', 'IV — Endocrinien/métabolique'],
            ['E78.5', 'Hyperlipidémie, sans précision', 'IV — Endocrinien/métabolique'],
            ['I10', 'Hypertension essentielle (primitive)', 'IX — Appareil circulatoire'],
            ['I20.9', 'Angine de poitrine, sans précision', 'IX — Appareil circulatoire'],
            ['I21.9', 'Infarctus aigu du myocarde, sans précision', 'IX — Appareil circulatoire'],
            ['I48.9', 'Fibrillation et flutter auriculaires', 'IX — Appareil circulatoire'],
            ['I50.9', 'Insuffisance cardiaque, sans précision', 'IX — Appareil circulatoire'],
            ['I63.9', 'Infarctus cérébral, sans précision', 'IX — Appareil circulatoire'],
            ['J18.9', 'Pneumopathie, sans précision', 'X — Appareil respiratoire'],
            ['J44.9', 'BPCO, sans précision', 'X — Appareil respiratoire'],
            ['J45.9', 'Asthme, sans précision', 'X — Appareil respiratoire'],
            ['J06.9', 'Infection aiguë des voies respiratoires supérieures', 'X — Appareil respiratoire'],
            ['K21.9', 'Reflux gastro-œsophagien sans œsophagite', 'XI — Appareil digestif'],
            ['K29.7', 'Gastrite, sans précision', 'XI — Appareil digestif'],
            ['K35.8', 'Appendicite aiguë, sans précision', 'XI — Appareil digestif'],
            ['K80.2', 'Calcul de la vésicule biliaire sans cholécystite', 'XI — Appareil digestif'],
            ['N39.0', 'Infection des voies urinaires, siège non précisé', 'XIV — Appareil génito-urinaire'],
            ['N18.9', 'Maladie rénale chronique, sans précision', 'XIV — Appareil génito-urinaire'],
            ['M54.5', 'Lombalgie basse', 'XIII — Ostéo-articulaire'],
            ['M79.7', 'Fibromyalgie', 'XIII — Ostéo-articulaire'],
            ['F32.9', 'Épisode dépressif, sans précision', 'V — Troubles mentaux'],
            ['F41.1', 'Anxiété généralisée', 'V — Troubles mentaux'],
            ['F10.2', 'Dépendance à l\'alcool', 'V — Troubles mentaux'],
            ['G43.9', 'Migraine, sans précision', 'VI — Système nerveux'],
            ['G40.9', 'Épilepsie, sans précision', 'VI — Système nerveux'],
            ['A09', 'Gastro-entérite et colite d\'origine infectieuse', 'I — Maladies infectieuses'],
            ['B34.9', 'Infection virale, sans précision', 'I — Maladies infectieuses'],
            ['R51', 'Céphalée', 'XVIII — Symptômes et signes'],
            ['R05', 'Toux', 'XVIII — Symptômes et signes'],
            ['R10.4', 'Douleurs abdominales, autres et non précisées', 'XVIII — Symptômes et signes'],
            ['R50.9', 'Fièvre, sans précision', 'XVIII — Symptômes et signes'],
            ['Z00.0', 'Examen médical général', 'XXI — Facteurs influant sur l\'état de santé'],
            ['Z34.9', 'Surveillance de grossesse normale', 'XXI — Facteurs influant sur l\'état de santé'],
        ];
        foreach ($icd10 as [$code, $label, $chapter]) {
            $manager->persist((new Icd10Code())->setCode($code)->setLabel($label)->setChapter($chapter));
        }

        // ─── Consentements RGPD ──────────────────────────────────────────────────
        $consentData = [
            [$patient1, 'care', 'granted', '2024-01-15 09:00:00'],
            [$patient1, 'data_sharing', 'granted', '2024-01-15 09:05:00'],
            [$patient2, 'care', 'granted', '2024-02-10 14:30:00'],
            [$patient3, 'care', 'refused', '2024-03-01 11:00:00'],
            [$patient4, 'dmp', 'withdrawn', '2024-04-20 16:15:00'],
        ];
        foreach ($consentData as [$patient, $type, $status, $recordedAt]) {
            $manager->persist(
                (new Consent())
                    ->setPatient($patient)
                    ->setType($type)
                    ->setStatus($status)
                    ->setRecordedAt(new \DateTime($recordedAt))
            );
        }

        $manager->flush();

        echo "\n=== Fixtures chargées avec succès ! ===\n";
        echo sprintf("  - %d médicaments créés\n", count($medData));
        echo "  - 5 patients, 6 utilisateurs, 4 consultations\n";
        echo sprintf("  - %d rendez-vous (semaines passées, en cours et à venir)\n", count($apptData));
        echo sprintf("  - %d chambres, %d lits (plan visuel)\n", count($roomData), count($beds));
        echo "  - 2 interventions chirurgicales, 4 constantes vitales\n";
        echo "  - 6 antécédents, 5 diagnostics\n";
        echo "  - 3 commentaires, 4 documents, 3 congés\n";
        echo "  - 5 prises de traitement, 4 personnes de confiance\n";
        echo sprintf("  - %d codes CIM-10, %d consentements\n", count($icd10), count($consentData));
        echo "\nComptes :\n";
        echo "  admin       / admin123\n";
        echo "  dr.martin   / password123 (Cardiologue)\n";
        echo "  dr.dubois   / password123 (Médecin Généraliste)\n";
        echo "  dr.leroy    / password123 (Chirurgien)\n";
        echo "  dr.bernard.a/ password123 (Anesthésiologiste)\n";
        echo "  inf.bernard / password123 (Infirmier)\n";
    }
}
