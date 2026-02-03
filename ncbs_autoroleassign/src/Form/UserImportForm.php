<?php

/**
 * UserImportForm
 * --------------
 * Bulk user import form for NCBS systems.
 *
 * This form allows administrators to upload a CSV file:
 *   - Create new Drupal user accounts
 *   - Skip already existing users
 *   - Assign one or more roles
 *   - Populate optional profile fields (if fields exist)
 *   - Log skipped/failed entries to watchdog
 *
 * Expected CSV headers:
 *   username, email, fullname, program, batch
 * 
 * @author Stingo36 <sahiltari36@gmail.com>
 * @updated 03-02-2026
 *
 * I trust my instincts. Logic proves them right.
 */

namespace Drupal\ncbs_autoroleassign\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\user\Entity\User;
use Drupal\user\RoleInterface;
use Drupal\taxonomy\Entity\Term;

class UserImportForm extends FormBase {

  public function getFormId() {
    return 'ncbs_autoroleassign_form';
  }

  public function buildForm(array $form, FormStateInterface $form_state) {

$form['instructions'] = [
      '#type' => 'markup',
      '#markup' => '
        <div class="alert alert-info" role="alert">
          <h5 class="mb-2"><strong>Instructions</strong></h5>
          <p>Upload a CSV file with the following headers: 
            <code>username, email, fullname, program, batch</code>. This form will create user accounts and assign roles and profile fields. Existing users will be skipped.
          </p>
          <p class="mb-1"><strong>Download CSV Templates:</strong></p>
          <ul class="mb-0">
            <li><a class="link-primary" href="https://intranet.ncbs.res.in/Rotation/modules/custom/ncbs_autoroleassign/assets/Lab Rotation/StudentImport.csv" download>Student CSV Template</a></li>
            <li><a class="link-primary" href="https://intranet.ncbs.res.in/Rotation/modules/custom/ncbs_autoroleassign/assets/Lab Rotation/FacultyImport.csv" download>Faculty CSV Template</a></li>
          </ul>
        </div>',
    ];

    $form['csv_file'] = [
      '#type' => 'file',
      '#title' => $this->t('Upload CSV file'),
      '#required' => TRUE,
    ];

    $form['roles'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Role(s) to assign'),
      '#required' => TRUE,
      '#description' => 'faculty,code_admin',
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => 'Import Users',
      '#button_type' => 'primary',
    ];

    return $form;
  }

  public function submitForm(array &$form, FormStateInterface $form_state) {

    $validators = ['file_validate_extensions' => ['csv']];
    $file = file_save_upload('csv_file', $validators, FALSE, 0);

    if (!$file) {
      $this->messenger()->addError('File upload failed.');
      return;
    }

    $file->setPermanent();
    $file->save();

    $rows = array_map('str_getcsv', array_filter(explode("\n", file_get_contents($file->getFileUri()))));

    if (count($rows) <= 1) {
      $this->messenger()->addError('CSV empty.');
      return;
    }

    $header = array_map('strtolower', array_map('trim', $rows[0]));
    unset($rows[0]);

    $username_index = array_search('username', $header);
    $email_index = array_search('email', $header);
    $fullname_index = array_search('fullname', $header);
    $program_index = array_search('program', $header);
    $batch_index = array_search('batch', $header);

    /* ---------------------------------------------------------
       SAFE FIELD CHECKING (THIS FIXES YOUR ERROR)
       --------------------------------------------------------- */

    $field_defs = \Drupal::service('entity_field.manager')->getFieldDefinitions('user', 'user');

    $has_fullname = isset($field_defs['field_full_name']);
    $has_program = isset($field_defs['field_user_program']);
    $has_batch = isset($field_defs['field_user_batch']);

    $allowed_programs = [];

    if ($has_program) {
      $allowed_programs = $field_defs['field_user_program']->getSetting('allowed_values') ?? [];
    }

    /* ---------------------------------------------------------
       VALIDATE ROLES
       --------------------------------------------------------- */

    $role_names = array_map('trim', explode(',', $form_state->getValue('roles')));
    $role_storage = \Drupal::entityTypeManager()->getStorage('user_role');

    $valid_roles = [];

    foreach ($role_names as $role_name) {
      $role = $role_storage->load($role_name);
      if ($role instanceof RoleInterface) {
        $valid_roles[] = $role_name;
      }
    }

    if (empty($valid_roles)) {
      $this->messenger()->addError('No valid roles.');
      return;
    }

    /* ---------------------------------------------------------
       PROCESS ROWS
       --------------------------------------------------------- */

    foreach ($rows as $row_index => $row) {

      $username = $username_index !== FALSE ? trim($row[$username_index] ?? '') : '';
      $email = $email_index !== FALSE ? trim($row[$email_index] ?? '') : '';
      $fullname = $fullname_index !== FALSE ? trim($row[$fullname_index] ?? '') : '';
      $program = $program_index !== FALSE ? trim($row[$program_index] ?? '') : '';
      $batch = $batch_index !== FALSE ? trim($row[$batch_index] ?? '') : '';

      if (!$username || !$email) {
        continue;
      }

      $existing = \Drupal::entityTypeManager()->getStorage('user')->loadByProperties(['name' => $username]);

      if (!empty($existing)) {
        $this->messenger()->addStatus("User $username exists. Skipped.");
        continue;
      }

      $user_data = [
        'name' => $username,
        'mail' => $email,
        'status' => 1,
      ];

      /* ---------- Optional Fields (SAFE) ---------- */

      if ($has_fullname && $fullname) {
        $user_data['field_full_name'] = $fullname;
      }

      if ($has_program && $program && isset($allowed_programs[$program])) {
        $user_data['field_user_program'] = $program;
      }

      if ($has_batch && $batch) {

        $terms = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadByProperties(['name' => $batch, 'vid' => 'batch']);
        $term = reset($terms);

        if ($term instanceof Term) {
          $user_data['field_user_batch'] = ['target_id' => $term->id()];
        }
      }

      /* ---------- Create user ---------- */

      try {

        $user = User::create($user_data);

        foreach ($valid_roles as $role) {
          $user->addRole($role);
        }

        $user->save();

        $this->messenger()->addStatus("Created $username");

      } catch (\Exception $e) {

        \Drupal::logger('user_upload')->error($e->getMessage());

      }
    }
  }
}
