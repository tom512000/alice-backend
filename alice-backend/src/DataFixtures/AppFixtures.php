<?php

namespace App\DataFixtures;

use App\Entity\Allergy;
use App\Entity\Medicine;
use App\Entity\Patient;
use App\Entity\Service;
use App\Entity\Specialty;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    private UserPasswordHasherInterface $passwordHasher;

    public function __construct(UserPasswordHasherInterface $passwordHasher)
    {
        $this->passwordHasher = $passwordHasher;
    }

    public function load(ObjectManager $manager): void
    {
        // Create Services
        $serviceCardiologie = new Service();
        $serviceCardiologie->setServiceName('Cardiologie');
        $manager->persist($serviceCardiologie);

        $serviceUrgences = new Service();
        $serviceUrgences->setServiceName('Urgences');
        $manager->persist($serviceUrgences);

        $servicePediatrie = new Service();
        $servicePediatrie->setServiceName('Pédiatrie');
        $manager->persist($servicePediatrie);

        // Create Specialties
        $specialtyCardio = new Specialty();
        $specialtyCardio->setName('Cardiologue');
        $manager->persist($specialtyCardio);

        $specialtyGeneraliste = new Specialty();
        $specialtyGeneraliste->setName('Médecin Généraliste');
        $manager->persist($specialtyGeneraliste);

        $specialtyInfirmier = new Specialty();
        $specialtyInfirmier->setName('Infirmier');
        $manager->persist($specialtyInfirmier);

        // Create Users
        $admin = new User();
        $admin->setLogin('admin');
        $admin->setPassword($this->passwordHasher->hashPassword($admin, 'admin123'));
        $admin->setRoles(['ROLE_ADMIN', 'ROLE_USER']);
        $admin->setLastname('Admin');
        $admin->setFirstname('Super');
        $admin->setGender('M');
        $admin->setService($serviceUrgences);
        $manager->persist($admin);

        $doctor1 = new User();
        $doctor1->setLogin('dr.martin');
        $doctor1->setPassword($this->passwordHasher->hashPassword($doctor1, 'password123'));
        $doctor1->setRoles(['ROLE_DOCTOR', 'ROLE_USER']);
        $doctor1->setLastname('Martin');
        $doctor1->setFirstname('Pierre');
        $doctor1->setGender('M');
        $doctor1->setNumber('12345');
        $doctor1->setSpecialty($specialtyCardio);
        $doctor1->setService($serviceCardiologie);
        $manager->persist($doctor1);

        $doctor2 = new User();
        $doctor2->setLogin('dr.dubois');
        $doctor2->setPassword($this->passwordHasher->hashPassword($doctor2, 'password123'));
        $doctor2->setRoles(['ROLE_DOCTOR', 'ROLE_USER']);
        $doctor2->setLastname('Dubois');
        $doctor2->setFirstname('Marie');
        $doctor2->setGender('F');
        $doctor2->setNumber('12346');
        $doctor2->setSpecialty($specialtyGeneraliste);
        $doctor2->setService($serviceUrgences);
        $manager->persist($doctor2);

        $nurse1 = new User();
        $nurse1->setLogin('inf.bernard');
        $nurse1->setPassword($this->passwordHasher->hashPassword($nurse1, 'password123'));
        $nurse1->setRoles(['ROLE_NURSE', 'ROLE_USER']);
        $nurse1->setLastname('Bernard');
        $nurse1->setFirstname('Sophie');
        $nurse1->setGender('F');
        $nurse1->setSpecialty($specialtyInfirmier);
        $nurse1->setService($servicePediatrie);
        $manager->persist($nurse1);

        // Create Allergies
        $allergyPenicilline = new Allergy();
        $allergyPenicilline->setName('Pénicilline');
        $manager->persist($allergyPenicilline);

        $allergyArachide = new Allergy();
        $allergyArachide->setName('Arachide');
        $manager->persist($allergyArachide);

        $allergyLatex = new Allergy();
        $allergyLatex->setName('Latex');
        $manager->persist($allergyLatex);

        // Create Medicines
        $medDoliprane = new Medicine();
        $medDoliprane->setName('Doliprane 1000mg');
        $manager->persist($medDoliprane);

        $medAmoxicilline = new Medicine();
        $medAmoxicilline->setName('Amoxicilline 500mg');
        $manager->persist($medAmoxicilline);

        $medIbuprofene = new Medicine();
        $medIbuprofene->setName('Ibuprofène 400mg');
        $manager->persist($medIbuprofene);

        $medAspirine = new Medicine();
        $medAspirine->setName('Aspirine 100mg');
        $manager->persist($medAspirine);

        // Create Patients
        $patient1 = new Patient();
        $patient1->setLastname('Dupont');
        $patient1->setFirstname('Jean');
        $patient1->setGender('M');
        $patient1->setEmail('jean.dupont@example.com');
        $patient1->setStreet('12 rue de la Paix');
        $patient1->setPhoneNumber('0612345678');
        $patient1->addAllergy($allergyPenicilline);
        $manager->persist($patient1);

        $patient2 = new Patient();
        $patient2->setLastname('Lefebvre');
        $patient2->setFirstname('Marie');
        $patient2->setGender('F');
        $patient2->setEmail('marie.lefebvre@example.com');
        $patient2->setStreet('34 avenue Victor Hugo');
        $patient2->setPhoneNumber('0623456789');
        $patient2->addAllergy($allergyLatex);
        $manager->persist($patient2);

        $patient3 = new Patient();
        $patient3->setLastname('Moreau');
        $patient3->setFirstname('Paul');
        $patient3->setGender('M');
        $patient3->setEmail('paul.moreau@example.com');
        $patient3->setStreet('56 boulevard Voltaire');
        $patient3->setPhoneNumber('0634567890');
        $manager->persist($patient3);

        $patient4 = new Patient();
        $patient4->setLastname('Petit');
        $patient4->setFirstname('Claire');
        $patient4->setGender('F');
        $patient4->setEmail('claire.petit@example.com');
        $patient4->setStreet('78 rue du Commerce');
        $patient4->setPhoneNumber('0645678901');
        $patient4->addAllergy($allergyArachide);
        $patient4->addAllergy($allergyLatex);
        $manager->persist($patient4);

        $manager->flush();

        echo "Fixtures loaded successfully!\n";
        echo "Admin user: admin / admin123\n";
        echo "Doctor 1: dr.martin / password123\n";
        echo "Doctor 2: dr.dubois / password123\n";
        echo "Nurse: inf.bernard / password123\n";
    }
}
