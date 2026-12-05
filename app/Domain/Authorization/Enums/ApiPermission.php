<?php

namespace App\Domain\Authorization\Enums;

enum ApiPermission: string
{
    // Role and User Administration
    case UserAssignRoles = 'user.assign_roles';
    case RoleManageSystem = 'role.manage_system';

    // Card Actions (Panel)
    case IdentifierAssign = 'identifier.assign';
    case IdentifierReplace = 'identifier.replace';
    case IdentifierBlock = 'identifier.block';
    case IdentifierReinstate = 'identifier.reinstate';
    case IdentifierRetire = 'identifier.retire';

    // Bulk & Sensitive Card Tools (Panel)
    case IdentifierRapidEnrol = 'identifier.rapid_enrol';
    case IdentifierImport = 'identifier.import';
    case IdentifierLookupOwner = 'identifier.lookup_owner';

    // API / Me & Preferences
    case ApiMeView = 'api.me.view';
    case ApiMePreferencesUpdate = 'api.me.preferences.update';

    // API / Parent Portal & Mobile App
    case ApiParentChildrenView = 'api.parent.children.view';
    case ApiParentLeaveCreate = 'api.parent.leave.create';
    case ApiParentCardsView = 'api.parent.cards.view';
    case ApiParentCardsReport = 'api.parent.cards.report';

    // API / Teacher Roll Call
    case ApiTeacherRollcallView = 'api.teacher.rollcall.view';
    case ApiTeacherRollcallRecord = 'api.teacher.rollcall.record';

    // API / Staff Self-View
    case ApiStaffSelfView = 'api.staff.self.view';

    // API / Operator Kiosk Actions
    case ApiOperatorManualMark = 'api.operator.manual_mark';
    case ApiOperatorRegisterCard = 'api.operator.register_card';

    /**
     * Get human-readable label for the permission.
     */
    public function label(): string
    {
        return match ($this) {
            self::UserAssignRoles => 'Kelola Penugasan Peran Pengguna (user.assign_roles)',
            self::RoleManageSystem => 'Kelola Peran Sistem (role.manage_system)',

            self::IdentifierAssign => 'Pendaftaran / Penugasan Kartu (identifier.assign)',
            self::IdentifierReplace => 'Penggantian Kartu (identifier.replace)',
            self::IdentifierBlock => 'Pemblokiran Kartu Hilang / Rusak (identifier.block)',
            self::IdentifierReinstate => 'Pemulihan / Pengaktifan Kartu (identifier.reinstate)',
            self::IdentifierRetire => 'Pensiunkan Kartu (identifier.retire)',

            self::IdentifierRapidEnrol => 'Pendaftaran Cepat Massal (identifier.rapid_enrol)',
            self::IdentifierImport => 'Impor Data Kartu CSV / Excel (identifier.import)',
            self::IdentifierLookupOwner => 'Pencarian Pemilik Kartu Sensitif (identifier.lookup_owner)',

            self::ApiMeView => 'Akses Profil & Kemampuan Akun (api.me.view)',
            self::ApiMePreferencesUpdate => 'Ubah Preferensi Akun (api.me.preferences.update)',

            self::ApiParentChildrenView => 'Lihat Data & Presensi Anak (api.parent.children.view)',
            self::ApiParentLeaveCreate => 'Pengajuan Izin Siswa (api.parent.leave.create)',
            self::ApiParentCardsView => 'Lihat Status Kartu Anak (api.parent.cards.view)',
            self::ApiParentCardsReport => 'Lapor Kartu Hilang (api.parent.cards.report)',

            self::ApiTeacherRollcallView => 'Lihat Sesi Jam Pelajaran (api.teacher.rollcall.view)',
            self::ApiTeacherRollcallRecord => 'Catat Presensi Jam Pelajaran (api.teacher.rollcall.record)',

            self::ApiStaffSelfView => 'Lihat Riwayat Presensi Sendiri (api.staff.self.view)',

            self::ApiOperatorManualMark => 'Kiosk: Presensi Manual Operator (api.operator.manual_mark)',
            self::ApiOperatorRegisterCard => 'Kiosk: Pendaftaran Kartu Operator (api.operator.register_card)',
        };
    }

    /**
     * Return all string values in an array.
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
