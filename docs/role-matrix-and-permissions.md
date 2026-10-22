# Role Matrix & Permission Catalogue (SchoolAbsen)

This document describes the role catalogue, permissions, and data scoping rules implemented in SchoolAbsen (PRD §3).

---

## 1. Role Catalogue & Data Scope

All roles are tenant-scoped to `school_id` using **Spatie Teams Mode**, except `super_admin` which is a global platform role (`school_id = null`).

| Role | Surface | Purpose | Data Scope | Panel Access |
|---|---|---|---|---|
| `super_admin` | Panel | Cross-school platform administration and provisioning | Global / Multi-School (explicit switch) | Yes |
| `school_admin` | Panel | Full management of a single school tenant | Whole School | Yes |
| `attendance_admin` (TU) | Panel | Daily attendance operations, RFID cards, corrections, reports | Whole School | Yes |
| `homeroom_teacher` | Panel + Mobile API | Homeroom class attendance and leave approval | Own Classes | Yes |
| `subject_teacher` | Panel + Mobile API | Hourly classroom roll call and session rosters | Own Teaching Sessions | Yes |
| `gate_operator` | Kiosk (Operator PIN) | Gate scanning, manual lookup/marking, card registration | Own School / Device | No |
| `staff` | Mobile API | Self-view of personal daily attendance | Self only | No |
| `guardian` | Mobile API | Monitoring attendance, leave submission, card status for children | Linked Children only | No |

### System Roles Rules
- Roles listed above have `is_system = true`.
- System roles **cannot be deleted**.
- School administrators can adjust permissions for system roles in their school, and can use the **Reset ke Standar** action to restore the default permission matrix.

---

## 2. Privilege Escalation Guards

The system enforces strict privilege-escalation barriers:
1. **Unheld Permissions**: An administrator cannot grant a permission to any role unless they themselves hold that permission.
2. **Super Admin Assignment**: The `super_admin` role can only be assigned by an existing `super_admin`.
3. **Last Admin Protection**: An administrator cannot remove their own last admin role.
4. **Last School Admin**: The last active `school_admin` in a school cannot be removed or suspended.

---

## 3. Custom API & Action Permissions Catalogue

Permissions are governed by the `App\Domain\Authorization\Enums\ApiPermission` backed enum:

### 3.1 Card & Identifier Management
- `identifier.assign`: Assign blank card to a student or staff member.
- `identifier.replace`: Inactivate old card and assign replacement card.
- `identifier.block`: Permanently block a lost/stolen card.
- `identifier.reinstate`: Reactivate a misplaced/suspended card.
- `identifier.retire`: Inactivate card upon graduation or resignation.
- `identifier.rapid_enrol`: Bulk classroom card enrollment mode.
- `identifier.import`: Batch import cards from CSV or spreadsheet.
- `identifier.lookup_owner`: Kiosk/Panel card tap identity lookup.

### 3.2 Parent Mobile API
- `api.parent.children.view`: View attendance and profiles of linked children.
- `api.parent.leave.create`: Submit leave requests for linked children.
- `api.parent.cards.view`: View card status for linked children.
- `api.parent.cards.report`: Report a lost card for linked child.

### 3.3 Teacher & Staff API
- `api.teacher.rollcall.view`: View hourly teaching sessions and rosters.
- `api.teacher.rollcall.record`: Record hourly classroom roll call.
- `api.staff.self.view`: View self attendance history.

### 3.4 Kiosk Operator API
- `api.operator.manual_mark`: Manually record student/staff entry or exit at kiosk.
- `api.operator.register_card`: Register new card directly from kiosk.

### 3.5 Profile & Self
- `api.me.view`: Access `/api/v1/me` profile, roles, and capabilities.
- `api.me.preferences.update`: Update personal locale and preferences.

---

## 4. Error Responses

When an API request lacks the required permission, a localized `403 Forbidden` response is returned:
```json
{
  "code": "permission_denied",
  "message": "Anda tidak memiliki izin untuk melakukan tindakan ini.",
  "required": "api.parent.leave.create"
}
```
*Note: The `required` field is only provided for authenticated requests.*
