<?php

namespace App\Enums;


enum RelationType: string
{
    case NEW = 'NEW';

    case PMS = 'PMS';

    case RTS = 'RTS';

    case TRANSFER = 'TRANSFER';

    case SUPPORT_REQUEST = 'SUPPORT_REQUEST';

    case HWBattery = 'HW.Battery';

    case HWBIOS = 'HW.BIOS';
    
    case HWDesktop = 'HW.Desktop';
    
    case HWFormat = 'HW.Format';
    
    case HWSSD = 'HW.SSD';

    case HWKiosk = 'HW.Kiosk';

    case HWLaptop = 'HW.Laptop';
    
    case HWMemory = 'HW.Memory';
    
    case HWMonitor = 'HW.Monitor';
    
    case SWAntivirus = 'SW.Antivirus';

    case SWRename = 'SW.Rename';

    case SWApplication = 'SW.Application';

    case SWBios = 'SW.Bios';
    
    case SWDesktop = 'SW.Desktop';
    
    case SWDomain = 'SW.Domain';
    
    case SWFiles = 'SW.Files';

    case SWFileSharing = 'SW.FileSharing';
    
    case SWHRIPS = 'SW.HRIPS';
    
    case SWInternet = 'SW.Internet';
    
    case SWLaptop = 'SW.Laptop';

    case SWO365 = 'SW.O365';
    
    case SWOS = 'SW.OS';
    
    case SWPrinter = 'SW.Printer';
    
    case SWScanner = 'SW.Scanner';

    case SWSophos = 'SW.Sophos';

    case SWAdministrator = 'SW.Administrator';

    case OtherAssistance = 'Other.Assistance';
  
    case OtherBackupFiles = 'Other.BackupFiles';
  
    case OtherNetwork = 'Other.Network';

    public function getValues(): array
    {
        return array_column(RelationType::case(), 'value');
    }

    public static function getKeyValues(): array
    {
        return array_column(RelationType::cases(), 'value', 'value');
    }

}