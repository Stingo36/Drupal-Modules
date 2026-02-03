
# README.md

```md
# NCBS Auto Role Assign

Bulk User Import + Role Assignment module for Drupal 10.x

This module allows administrators to upload a CSV file to:

• Create Drupal user accounts  
• Skip existing users automatically  
• Assign one or multiple roles  
• Populate optional profile fields (if they exist)  
• Safely ignore missing fields  
• Log failures to watchdog  

---

## Features

- CSV based bulk user creation
- Multiple role assignment (comma separated)
- Safe optional field population
- Skips duplicates automatically
- Admin UI form
- Clean logging

---

## Installation

Place the module inside:

```

modules/custom/ncbs_autoroleassign

````
drush en ncbs_autoroleassign -y
````

---

## Navigation

After enabling:

```
Admin → Configuration → NCBS → Import Users
```

Direct URL:

```
/admin/config/ncbs/import-users
```

---

##  CSV Format

### Required headers

```
username, email
```

### Optional headers

```
fullname, program, batch
```

### Example

```csv
username,email,fullname,program,batch
john.doe,john@ncbs.res.in,John Doe,PhD,2024
jane.smith,jane@ncbs.res.in,Jane Smith,MSc,2023
```

---

## Field Mapping

These fields are **optional** and only used if they exist on the user entity.

| CSV Column | Drupal Field       | Type                        |
| ---------- | ------------------ | --------------------------- |
| fullname   | field_full_name    | Text                        |
| program    | field_user_program | List                        |
| batch      | field_user_batch   | Taxonomy (batch vocabulary) |

If a field does not exist → it is silently ignored (no error).

---

## Roles

Enter roles as comma-separated machine names:

```
faculty,code_admin,student
```

Only valid roles are applied.

Invalid roles are ignored.

---

## Behavior Rules

### New user

✔ Created
✔ Roles assigned
✔ Optional fields filled

### Existing user

✔ Skipped
✔ No overwrite

### Missing fields

✔ Safely ignored

### Invalid CSV row

✔ Skipped

### Errors

✔ Logged to watchdog (`user_upload` channel)

---

## Permissions

Requires:

```
administer users
```

Only admins can access the form.

---

## Module Structure

```
ncbs_autoroleassign/
│
├── src/Form/UserImportForm.php
├── ncbs_autoroleassign.info.yml
├── ncbs_autoroleassign.links.menu.yml
├── ncbs_autoroleassign.routing.yml
└── README.md
```

---

## Safety Notes

* Users are created active (status = 1)
* Password reset email can be handled separately
* Does NOT overwrite existing users
* Only loads safe taxonomy terms
* Validates roles before assigning

---

## Recommended Workflow

1. Download template CSV
2. Fill data
3. Upload
4. Enter roles
5. Import
6. Done

---

## Logging

Check logs:

```
Reports → Recent log messages
```

Filter by:

```
user_upload
```

---

## Tips

### Export template quickly

```bash
echo "username,email,fullname,program,batch" > template.csv
```

### Clear caches after install

```bash
drush cr
```

---

## Author

Sahil Tari (Stingo36)

"I trust my instincts. Logic proves them right."

---

