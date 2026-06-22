<?php

namespace Database\Seeders;

use App\Models\ChecklistTemplate;
use App\Models\EquipmentType;
use Illuminate\Database\Seeder;

class ChecklistTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [

            // ─────────────────────────────────────────────────
            // DESKTOP
            // ─────────────────────────────────────────────────
            'desktop' => [
                [
                    'section'            => 'Hardware Cleaning, Inspection and Preservation Activities',
                    'component'          => 'Monitor',
                    'activity_performed' => 'Adjusted brightness/position',
                ],
                [
                    'section'            => 'Hardware Cleaning, Inspection and Preservation Activities',
                    'component'          => 'Keyboard',
                    'activity_performed' => 'Ensured proper responsiveness',
                ],
                [
                    'section'            => 'Hardware Cleaning, Inspection and Preservation Activities',
                    'component'          => 'Mouse',
                    'activity_performed' => 'Ensured smooth tracking',
                ],
                [
                    'section'            => 'Hardware Cleaning, Inspection and Preservation Activities',
                    'component'          => 'System Unit Casing and Cooling Vents',
                    'activity_performed' => 'Ensured proper ventilation/placement',
                ],
                [
                    'section'            => 'Hardware Cleaning, Inspection and Preservation Activities',
                    'component'          => 'Power Cables',
                    'activity_performed' => 'Inspected and secured/tightened connections; avoided strain',
                ],
                [
                    'section'            => 'Hardware Cleaning, Inspection and Preservation Activities',
                    'component'          => 'Network Connectivity Devices',
                    'activity_performed' => 'Re-seated and secured connections, ensured proper routing, and verified wireless detection (if applicable)',
                ],
                [
                    'section'            => 'Hardware Cleaning, Inspection and Preservation Activities',
                    'component'          => 'AVR / UPS Battery',
                    'activity_performed' => 'Tested functionality; ensured stable connection',
                ],
                [
                    'section'            => 'Hardware Cleaning, Inspection and Preservation Activities',
                    'component'          => 'Ports (USB/HDMI/LAN)',
                    'activity_performed' => 'Tested ports; ensured firm connections',
                ],
                [
                    'section'            => 'System Optimization and Performance Improvement',
                    'component'          => 'Boot Performance',
                    'activity_performed' => 'Optimized startup programs',
                ],
                [
                    'section'            => 'System Optimization and Performance Improvement',
                    'component'          => 'CPU / Memory',
                    'activity_performed' => 'Closed/disabled unnecessary processes',
                ],
                [
                    'section'            => 'System Optimization and Performance Improvement',
                    'component'          => 'Disk Health and Storage',
                    'activity_performed' => 'Performed clean up and optimization',
                ],
                [
                    'section'            => 'System Updates and Stability',
                    'component'          => 'OS Updates',
                    'activity_performed' => 'Installed latest updates and patches',
                ],
                [
                    'section'            => 'System Updates and Stability',
                    'component'          => 'Drivers',
                    'activity_performed' => 'Updated critical drivers',
                ],
                [
                    'section'            => 'System Updates and Stability',
                    'component'          => 'Applications',
                    'activity_performed' => 'Removed unauthorized apps; verified functionality',
                ],
                [
                    'section'            => 'Security Hardening and Backup',
                    'component'          => 'Antivirus',
                    'activity_performed' => 'Updated and performed scan',
                ],
                [
                    'section'            => 'Security Hardening and Backup',
                    'component'          => 'Firewall',
                    'activity_performed' => 'Enabled and verified configuration',
                ],
                [
                    'section'            => 'Security Hardening and Backup',
                    'component'          => 'Backup',
                    'activity_performed' => 'Verified recent backup',
                ],
            ],

            // ─────────────────────────────────────────────────
            // LAPTOP
            // ─────────────────────────────────────────────────
            'laptop' => [
                [
                    'section'            => 'Hardware Cleaning, Inspection and Preservation Activities',
                    'component'          => 'Screen',
                    'activity_performed' => 'Adjusted brightness/position',
                ],
                [
                    'section'            => 'Hardware Cleaning, Inspection and Preservation Activities',
                    'component'          => 'Keyboard',
                    'activity_performed' => 'Ensured proper responsiveness',
                ],
                [
                    'section'            => 'Hardware Cleaning, Inspection and Preservation Activities',
                    'component'          => 'Touchpad',
                    'activity_performed' => 'Ensured smooth tracking',
                ],
                [
                    'section'            => 'Hardware Cleaning, Inspection and Preservation Activities',
                    'component'          => 'Cooling Vent',
                    'activity_performed' => 'Ensured proper airflow and ventilation',
                ],
                [
                    'section'            => 'Hardware Cleaning, Inspection and Preservation Activities',
                    'component'          => 'Ports (Charging/USB/HDMI/Audio, etc.)',
                    'activity_performed' => 'Tested ports; ensured firm connections and functionality',
                ],
                [
                    'section'            => 'Hardware Cleaning, Inspection and Preservation Activities',
                    'component'          => 'Battery',
                    'activity_performed' => 'Checked health, calibrated if needed, inspected for damage',
                ],
                [
                    'section'            => 'Hardware Cleaning, Inspection and Preservation Activities',
                    'component'          => 'Audio Devices (Speaker/Mic)',
                    'activity_performed' => 'Tested audio output and microphone; ensured proper function',
                ],
                [
                    'section'            => 'System Optimization and Performance Improvement',
                    'component'          => 'Boot Performance',
                    'activity_performed' => 'Optimized startup programs',
                ],
                [
                    'section'            => 'System Optimization and Performance Improvement',
                    'component'          => 'CPU / Memory',
                    'activity_performed' => 'Closed/disabled unnecessary processes',
                ],
                [
                    'section'            => 'System Optimization and Performance Improvement',
                    'component'          => 'Disk Health and Storage',
                    'activity_performed' => 'Performed clean up and optimization',
                ],
                [
                    'section'            => 'System Updates and Stability',
                    'component'          => 'OS Updates',
                    'activity_performed' => 'Installed latest updates and patches',
                ],
                [
                    'section'            => 'System Updates and Stability',
                    'component'          => 'Drivers',
                    'activity_performed' => 'Updated critical drivers',
                ],
                [
                    'section'            => 'System Updates and Stability',
                    'component'          => 'Applications',
                    'activity_performed' => 'Removed unauthorized apps; verified functionality',
                ],
                [
                    'section'            => 'Security Hardening and Backup',
                    'component'          => 'Antivirus',
                    'activity_performed' => 'Updated and performed scan',
                ],
                [
                    'section'            => 'Security Hardening and Backup',
                    'component'          => 'Firewall',
                    'activity_performed' => 'Enabled and verified configuration',
                ],
                [
                    'section'            => 'Security Hardening and Backup',
                    'component'          => 'Backup',
                    'activity_performed' => 'Verified recent backup',
                ],
            ],

            // ─────────────────────────────────────────────────
            // PRINTER / SCANNER
            // ─────────────────────────────────────────────────
            'printer_scanner' => [
                [
                    'section'            => 'Hardware Cleaning and Inspection',
                    'component'          => 'Power & Startup',
                    'activity_performed' => 'Turned on printer; checked proper startup with no errors or unusual noise',
                ],
                [
                    'section'            => 'Hardware Cleaning and Inspection',
                    'component'          => 'Control Panel',
                    'activity_performed' => 'Checked screen/buttons are responsive',
                ],
                [
                    'section'            => 'Hardware Cleaning and Inspection',
                    'component'          => 'Ink/Toner & Cartridge',
                    'activity_performed' => 'Verified levels, proper installation, and no leaks/issues',
                ],
                [
                    'section'            => 'Hardware Cleaning and Inspection',
                    'component'          => 'Paper Feed',
                    'activity_performed' => 'Checked paper tray, smooth feeding, and no paper jams',
                ],
                [
                    'section'            => 'Hardware Cleaning and Inspection',
                    'component'          => 'Print Head and Nozzle',
                    'activity_performed' => 'Performed print nozzle cleaning and print head alignment',
                ],
                [
                    'section'            => 'Print Function & Document Handling',
                    'component'          => 'Print/Scan/Copy',
                    'activity_performed' => 'Printed a test page and tested scan/copy/functions for clear, correct, and legible output',
                ],
                [
                    'section'            => 'Print Function & Document Handling',
                    'component'          => 'Print Quality',
                    'activity_performed' => 'Checked if output is clear and readable',
                ],
                [
                    'section'            => 'Connectivity & System Updates',
                    'component'          => 'Connection',
                    'activity_performed' => 'Checked USB/Wi-Fi/network connectivity and print response',
                ],
                [
                    'section'            => 'Connectivity & System Updates',
                    'component'          => 'Firmware & Drivers',
                    'activity_performed' => 'Checked/updated printer firmware and drivers',
                ],
            ],

            // ─────────────────────────────────────────────────
            // SERVER
            // ─────────────────────────────────────────────────
            'server' => [
                [
                    'section'            => 'Hardware Cleaning, Inspection and Preservation Activities',
                    'component'          => 'Server Chassis',
                    'activity_performed' => 'Ensured proper placement/ventilation',
                ],
                [
                    'section'            => 'Hardware Cleaning, Inspection and Preservation Activities',
                    'component'          => 'Cooling Fans / Vents',
                    'activity_performed' => 'Ensured proper airflow and no blockage',
                ],
                [
                    'section'            => 'Hardware Cleaning, Inspection and Preservation Activities',
                    'component'          => 'Power Supply / Cables',
                    'activity_performed' => 'Inspected power cables and connections; ensured stable power',
                ],
                [
                    'section'            => 'Hardware Cleaning, Inspection and Preservation Activities',
                    'component'          => 'Network Ports / LAN',
                    'activity_performed' => 'Checked Ethernet ports and cables; ensured secure connection',
                ],
                [
                    'section'            => 'Hardware Cleaning, Inspection and Preservation Activities',
                    'component'          => 'Storage Drives (HDD/SSD)',
                    'activity_performed' => 'Checked physical condition and connection of drives',
                ],
                [
                    'section'            => 'Hardware Cleaning, Inspection and Preservation Activities',
                    'component'          => 'RAID/Drive Indicators',
                    'activity_performed' => 'Verified drive status lights/RAID indicators are normal',
                ],
                [
                    'section'            => 'System Optimization and Performance Improvement',
                    'component'          => 'Boot Performance',
                    'activity_performed' => 'Checked startup time and system responsiveness',
                ],
                [
                    'section'            => 'System Optimization and Performance Improvement',
                    'component'          => 'CPU / Memory',
                    'activity_performed' => 'Checked usage; closed unnecessary processes if applicable',
                ],
                [
                    'section'            => 'System Optimization and Performance Improvement',
                    'component'          => 'Disk Health and Storage',
                    'activity_performed' => 'Performed clean up and optimization',
                ],
                [
                    'section'            => 'System Updates and Stability',
                    'component'          => 'OS Updates',
                    'activity_performed' => 'Installed latest updates and patches',
                ],
                [
                    'section'            => 'System Updates and Stability',
                    'component'          => 'Drivers',
                    'activity_performed' => 'Updated critical drivers',
                ],
                [
                    'section'            => 'System Updates and Stability',
                    'component'          => 'Applications',
                    'activity_performed' => 'Removed unused/unauthorized apps; verified functionality',
                ],
                [
                    'section'            => 'System Updates and Stability',
                    'component'          => 'Firmware',
                    'activity_performed' => 'Updated server firmware (BIOS/RAID if applicable)',
                ],
                [
                    'section'            => 'Security Hardening and Backup',
                    'component'          => 'Antivirus',
                    'activity_performed' => 'Updated and performed scan',
                ],
                [
                    'section'            => 'Security Hardening and Backup',
                    'component'          => 'Firewall',
                    'activity_performed' => 'Enabled and verified configuration',
                ],
                [
                    'section'            => 'Security Hardening and Backup',
                    'component'          => 'Backup',
                    'activity_performed' => 'Verified recent backup',
                ],
            ],
        ];

        foreach ($templates as $slug => $items) {
            $type = EquipmentType::where('slug', $slug)->firstOrFail();

            foreach ($items as $order => $item) {
                ChecklistTemplate::firstOrCreate(
                    [
                        'equipment_type_id' => $type->id,
                        'component'         => $item['component'],
                        'section'           => $item['section'],
                    ],
                    [
                        'activity_performed' => $item['activity_performed'],
                        'sort_order'         => $order + 1,
                        'is_active'          => true,
                    ]
                );
            }
        }
    }
}