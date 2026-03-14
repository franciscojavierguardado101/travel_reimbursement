<?php

namespace Drupal\travel_reimbursement\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Travel Reimbursement public form.
 */
class TravelReimbursementForm extends FormBase {

  const IRS_RATE = 0.70;

  public function getFormId() {
    return 'travel_reimbursement_form';
  }

  public function buildForm(array $form, FormStateInterface $form_state) {
    $form['#attached']['library'][] = 'travel_reimbursement/travel_reimbursement';
    $form['#tree'] = TRUE;

    // ── TRAVELER INFO ─────────────────────────────────────────────────────────
    $form['traveler'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Traveler Information'),
      '#attributes' => ['class' => ['tr-section']],
    ];
    $form['traveler']['full_name'] = ['#type' => 'textfield', '#title' => $this->t('Full Name'), '#required' => TRUE, '#attributes' => ['placeholder' => 'e.g. Jane Doe']];
    $form['traveler']['employee_id'] = ['#type' => 'textfield', '#title' => $this->t('Employee ID'), '#attributes' => ['placeholder' => 'e.g. EMP-00123']];
    $form['traveler']['department'] = ['#type' => 'textfield', '#title' => $this->t('Department'), '#attributes' => ['placeholder' => 'e.g. Marketing']];
    $form['traveler']['manager'] = ['#type' => 'textfield', '#title' => $this->t('Manager Name'), '#attributes' => ['placeholder' => 'e.g. John Smith']];
    $form['traveler']['trip_purpose'] = ['#type' => 'textarea', '#title' => $this->t('Purpose of Travel'), '#rows' => 2, '#attributes' => ['placeholder' => 'e.g. Annual sales conference in Chicago']];

    // ── TRIPS ─────────────────────────────────────────────────────────────────
    $trip_count = $form_state->get('trip_count') ?? 1;
    $form_state->set('trip_count', $trip_count);

    $form['trips_wrapper'] = [
      '#type' => 'container',
      '#attributes' => ['id' => 'trips-wrapper', 'class' => ['tr-trips-wrapper']],
    ];
    $form['trips_wrapper']['trips_title'] = ['#markup' => '<h3 class="tr-section-title">' . $this->t('Trips') . '</h3>'];

    for ($t = 0; $t < $trip_count; $t++) {
      $expense_count_key = 'expense_count_' . $t;
      $expense_count = $form_state->get($expense_count_key) ?? 1;
      $form_state->set($expense_count_key, $expense_count);

      $form['trips_wrapper']['trips'][$t] = [
        '#type' => 'fieldset',
        '#title' => $this->t('Trip @num', ['@num' => $t + 1]),
        '#attributes' => ['class' => ['tr-trip-fieldset']],
      ];
      $form['trips_wrapper']['trips'][$t]['destination'] = ['#type' => 'textfield', '#title' => $this->t('Destination'), '#required' => TRUE, '#attributes' => ['placeholder' => 'e.g. Chicago, IL']];
      $form['trips_wrapper']['trips'][$t]['start_date'] = ['#type' => 'date', '#title' => $this->t('Start Date'), '#required' => TRUE];
      $form['trips_wrapper']['trips'][$t]['end_date'] = ['#type' => 'date', '#title' => $this->t('End Date'), '#required' => TRUE];
      $form['trips_wrapper']['trips'][$t]['notes'] = ['#type' => 'textfield', '#title' => $this->t('Trip Notes'), '#attributes' => ['placeholder' => 'e.g. Attended 3-day conference']];

      // ── MILEAGE TRACKER ────────────────────────────────────────────────────
      $form['trips_wrapper']['trips'][$t]['mileage'] = [
        '#type' => 'fieldset',
        '#title' => $this->t('Mileage Tracker'),
        '#attributes' => ['class' => ['tr-mileage-fieldset']],
      ];
      $form['trips_wrapper']['trips'][$t]['mileage']['miles_driven'] = [
        '#type' => 'number',
        '#title' => $this->t('Miles Driven'),
        '#step' => '0.1',
        '#min' => '0',
        '#attributes' => ['placeholder' => '0', 'class' => ['tr-miles-input'], 'data-trip' => $t],
        '#description' => $this->t('IRS standard rate: $0.70 per mile (2025)'),
      ];
      $form['trips_wrapper']['trips'][$t]['mileage']['mileage_reimbursement'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Mileage Reimbursement (auto-calculated)'),
        '#attributes' => ['readonly' => 'readonly', 'class' => ['tr-mileage-result'], 'data-trip' => $t, 'placeholder' => '$0.00'],
        '#description' => $this->t('Miles × $0.70 IRS rate'),
      ];
      $form['trips_wrapper']['trips'][$t]['mileage']['vehicle_description'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Vehicle / Route Description'),
        '#attributes' => ['placeholder' => 'e.g. Personal vehicle, home to O\'Hare Airport'],
      ];

      // ── EXPENSES per trip ──────────────────────────────────────────────────
      $form['trips_wrapper']['trips'][$t]['expenses_wrapper'] = [
        '#type' => 'container',
        '#attributes' => ['id' => 'expenses-wrapper-' . $t, 'class' => ['tr-expenses-wrapper']],
      ];
      $form['trips_wrapper']['trips'][$t]['expenses_wrapper']['expenses_title'] = ['#markup' => '<h4 class="tr-expenses-title">' . $this->t('Expenses for this Trip') . '</h4>'];

      for ($e = 0; $e < $expense_count; $e++) {
        $form['trips_wrapper']['trips'][$t]['expenses_wrapper']['expenses'][$e] = [
          '#type' => 'fieldset',
          '#title' => $this->t('Expense @num', ['@num' => $e + 1]),
          '#attributes' => ['class' => ['tr-expense-fieldset']],
        ];
        $form['trips_wrapper']['trips'][$t]['expenses_wrapper']['expenses'][$e]['expense_type'] = [
          '#type' => 'select',
          '#title' => $this->t('Expense Type'),
          '#options' => [
            'hotel' => $this->t('Hotel / Lodging'),
            'meal' => $this->t('Meal / Per Diem'),
            'transport' => $this->t('Transport / Airfare'),
            'ground' => $this->t('Ground Transport / Taxi / Rideshare'),
            'parking' => $this->t('Parking / Tolls'),
            'conference' => $this->t('Conference / Registration Fee'),
            'other' => $this->t('📎 Other'),
          ],
        ];
        $form['trips_wrapper']['trips'][$t]['expenses_wrapper']['expenses'][$e]['description'] = ['#type' => 'textfield', '#title' => $this->t('Description'), '#attributes' => ['placeholder' => 'e.g. Marriott Hotel 2 nights']];
        $form['trips_wrapper']['trips'][$t]['expenses_wrapper']['expenses'][$e]['amount'] = ['#type' => 'number', '#title' => $this->t('Amount ($)'), '#step' => '0.01', '#min' => '0', '#required' => TRUE, '#attributes' => ['placeholder' => '0.00']];
        $form['trips_wrapper']['trips'][$t]['expenses_wrapper']['expenses'][$e]['expense_date'] = ['#type' => 'date', '#title' => $this->t('Date of Expense')];
        $form['trips_wrapper']['trips'][$t]['expenses_wrapper']['expenses'][$e]['receipt_number'] = ['#type' => 'textfield', '#title' => $this->t('Receipt / Reference Number'), '#attributes' => ['placeholder' => 'e.g. REC-2026-001']];
        $form['trips_wrapper']['trips'][$t]['expenses_wrapper']['expenses'][$e]['reimbursable'] = [
          '#type' => 'select',
          '#title' => $this->t('Reimbursable?'),
          '#options' => ['yes' => $this->t('Yes — Fully Reimbursable'), 'partial' => $this->t('Partial — See Notes'), 'no' => $this->t('No — Personal Expense')],
        ];
      }

      $form['trips_wrapper']['trips'][$t]['expenses_wrapper']['add_expense'] = [
        '#type' => 'submit',
        '#value' => $this->t('+ Add Another Expense'),
        '#name' => 'add_expense_' . $t,
        '#submit' => ['::addExpense'],
        '#ajax' => ['callback' => '::addExpenseCallback', 'wrapper' => 'expenses-wrapper-' . $t],
        '#attributes' => ['class' => ['tr-btn-add-expense'], 'data-trip' => $t],
        '#limit_validation_errors' => [],
      ];
    }

    $form['trips_wrapper']['add_trip'] = [
      '#type' => 'submit',
      '#value' => $this->t('+ Add Another Trip'),
      '#submit' => ['::addTrip'],
      '#ajax' => ['callback' => '::addTripCallback', 'wrapper' => 'trips-wrapper'],
      '#attributes' => ['class' => ['tr-btn-add-trip']],
      '#limit_validation_errors' => [],
    ];

    // ── APPROVAL WORKFLOW ─────────────────────────────────────────────────────
    $form['approval'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Approval Workflow'),
      '#attributes' => ['class' => ['tr-section', 'tr-approval-section']],
    ];
    $form['approval']['approval_intro'] = [
      '#markup' => '<p class="tr-approval-intro">' . $this->t('Complete this section to formally submit your reimbursement request for manager approval.') . '</p>',
    ];
    $form['approval']['approver_name'] = ['#type' => 'textfield', '#title' => $this->t('Approving Manager Name'), '#required' => TRUE, '#attributes' => ['placeholder' => 'e.g. John Smith']];
    $form['approval']['approval_status'] = [
      '#type' => 'select',
      '#title' => $this->t('Approval Status'),
      '#options' => [
        'pending' => $this->t('Pending Review'),
        'approved' => $this->t('Approved'),
        'approved_partial' => $this->t('Approved — Partial Amount'),
        'rejected' => $this->t('Rejected'),
        'more_info' => $this->t('More Information Required'),
      ],
      '#default_value' => 'pending',
    ];
    $form['approval']['approval_date'] = ['#type' => 'date', '#title' => $this->t('Approval Date')];
    $form['approval']['approval_notes'] = ['#type' => 'textarea', '#title' => $this->t('Approval Notes / Comments'), '#rows' => 3, '#attributes' => ['placeholder' => 'e.g. All receipts verified. Hotel exceeds per diem by $42, approved as exception.']];
    $form['approval']['divider'] = [
      '#markup' => '<div class="tr-signature-divider"><p class="tr-signature-label">' . $this->t('Electronic Signature') . '</p></div>',
    ];
    $form['approval']['submitter_signature'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Submitter Signature (type full legal name)'),
      '#required' => TRUE,
      '#attributes' => ['placeholder' => 'Type your full legal name to sign', 'class' => ['tr-signature-input']],
      '#description' => $this->t('By typing your name, you certify all expenses are accurate and comply with company travel policy.'),
    ];
    $form['approval']['submission_date'] = ['#type' => 'date', '#title' => $this->t('Submission Date'), '#default_value' => date('Y-m-d')];

    // ── SUBMIT ────────────────────────────────────────────────────────────────
    $form['actions'] = ['#type' => 'actions'];
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Submit Reimbursement Request'),
      '#attributes' => ['class' => ['tr-btn-submit']],
    ];

    return $form;
  }

  public function addTripCallback(array &$form, FormStateInterface $form_state) {
    return $form['trips_wrapper'];
  }

  public function addTrip(array &$form, FormStateInterface $form_state) {
    $form_state->set('trip_count', ($form_state->get('trip_count') ?? 1) + 1);
    $form_state->setRebuild(TRUE);
  }

  public function addExpenseCallback(array &$form, FormStateInterface $form_state) {
    $trigger = $form_state->getTriggeringElement();
    $t = $trigger['#attributes']['data-trip'];
    return $form['trips_wrapper']['trips'][$t]['expenses_wrapper'];
  }

  public function addExpense(array &$form, FormStateInterface $form_state) {
    $trigger = $form_state->getTriggeringElement();
    $t = $trigger['#attributes']['data-trip'];
    $key = 'expense_count_' . $t;
    $form_state->set($key, ($form_state->get($key) ?? 1) + 1);
    $form_state->setRebuild(TRUE);
  }

  public function validateForm(array &$form, FormStateInterface $form_state) {}

  public function submitForm(array &$form, FormStateInterface $form_state) {
    $session = \Drupal::request()->getSession();
    $session->set('travel_reimbursement_data', $form_state->getValues());
    $form_state->setRedirect('travel_reimbursement.summary');
  }

}
