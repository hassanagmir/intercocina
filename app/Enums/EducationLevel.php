<?php

namespace App\Enums;

enum EducationLevel: string
{
    case Bac = 'Baccalauréat';

    // Vocational training
    case ProfessionalSpecialization = 'Spécialisation professionnelle';
    case ProfessionalQualification = 'Qualification professionnelle';
    case Technician = 'Technicien';
    case SpecializedTechnician = 'Technicien spécialisé';

    // Bac+2
    case DEUG = 'DEUG';
    case DEUP = 'DEUP';
    case DUT = 'DUT';
    case BTS = 'BTS';
    case Bac2 = 'Bac+2';

    // Bac+3
    case Professional = 'Licence professionnelle';
    case Fundamental = 'Licence fondamentale';
    case Bachelor = 'Bachelor';

    // Bac+5
    case Engineering = "Diplôme d'ingénieur";
    case Master = 'Master';
    case SpecializedMaster = 'Master spécialisé';

    // Research
    case Doctorate = 'Doctorat';
}