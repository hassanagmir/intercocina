<?php

namespace App\Enums;

enum EducationLevel: string
{
    case Bac = 'Bac';
    case Technician = 'Technicien';
    case SpecializedTechnician = 'Technicien spécialisé';
    case Master = 'Master';
    case Doctorate = 'Doctorat';
    case Bac2 = 'Bac+2';
    case Professional = 'Licence professionnelle';
    case Fundamental = 'Licence fondamentale';
}
