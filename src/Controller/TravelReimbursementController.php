<?php

namespace Drupal\travel_reimbursement\Controller;

use Drupal\Core\Controller\ControllerBase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Controller for Travel Reimbursement summary and CSV download.
 */
class TravelReimbursementController extends ControllerBase {

  public function summary() {
    $session = \Drupal::request()->getSession();
    $data = $session->get('travel_reimbursement_data');

    if (empty($data)) {
      return [
        '#markup' => '<p class="tr-no-data">' . $this->t('No data found. Please <a href="/travel-reimbursement">fill out the form</a> first.') . '</p>',
      ];
    }

    $traveler = $data['traveler'] ?? [];
    $trips = $data['trips_wrapper']['trips'] ?? [];

    // Calculate totals by type.
    $totals = [
      'hotel' => 0,
      'meal' => 0,
      'transport' => 0,
      'ground' => 0,
      'parking' => 0,
      'conference' => 0,
      'other' => 0,
    ];
    $grand_total = 0;

    foreach ($trips as $trip) {
      foreach ($trip['expenses_wrapper']['expenses'] ?? [] as $expense) {
        $amount = (float) ($expense['amount'] ?? 0);
        $type = $expense['expense_type'] ?? 'other';
        if ($expense['reimbursable'] !== 'no') {
          $totals[$type] = ($totals[$type] ?? 0) + $amount;
          $grand_total += $amount;
        }
      }
    }

    // Format totals.
    $formatted_totals = [];
    $type_labels = [
      'hotel' => '🏨 Hotel / Lodging',
      'meal' => '🍽️ Meals / Per Diem',
      'transport' => '✈️ Transport / Airfare',
      'ground' => '🚗 Ground Transport',
      'parking' => '🅿️ Parking / Tolls',
      'conference' => '🎫 Conference Fees',
      'other' => '📎 Other',
    ];
    foreach ($totals as $type => $amount) {
      if ($amount > 0) {
        $formatted_totals[$type] = [
          'label' => $type_labels[$type] ?? $type,
          'amount' => number_format($amount, 2),
        ];
      }
    }

    return [
      '#theme' => 'travel_reimbursement_summary',
      '#traveler' => $traveler,
      '#trips' => $trips,
      '#totals' => $formatted_totals,
      '#grand_total' => number_format($grand_total, 2),
      '#attached' => ['library' => ['travel_reimbursement/travel_reimbursement']],
    ];
  }

  public function downloadCsv() {
    $session = \Drupal::request()->getSession();
    $data = $session->get('travel_reimbursement_data');

    if (empty($data)) {
      return new Response('No data available.', 404);
    }

    $traveler = $data['traveler'] ?? [];
    $trips = $data['trips_wrapper']['trips'] ?? [];

    $response = new StreamedResponse(function () use ($traveler, $trips) {
      $handle = fopen('php://output', 'w');

      fputcsv($handle, ['TRAVEL REIMBURSEMENT REQUEST']);
      fputcsv($handle, ['Full Name', $traveler['full_name'] ?? '']);
      fputcsv($handle, ['Employee ID', $traveler['employee_id'] ?? '']);
      fputcsv($handle, ['Department', $traveler['department'] ?? '']);
      fputcsv($handle, ['Manager', $traveler['manager'] ?? '']);
      fputcsv($handle, ['Trip Purpose', $traveler['trip_purpose'] ?? '']);
      fputcsv($handle, ['Submission Date', date('Y-m-d')]);
      fputcsv($handle, []);

      fputcsv($handle, ['EXPENSES']);
      fputcsv($handle, [
        'Trip #', 'Destination', 'Start Date', 'End Date',
        'Expense #', 'Type', 'Description', 'Amount', 'Date', 'Receipt #', 'Reimbursable',
      ]);

      $grand_total = 0;
      foreach ($trips as $t_idx => $trip) {
        foreach ($trip['expenses_wrapper']['expenses'] ?? [] as $e_idx => $expense) {
          $amount = (float) ($expense['amount'] ?? 0);
          $grand_total += $amount;
          fputcsv($handle, [
            $t_idx + 1,
            $trip['destination'] ?? '',
            $trip['start_date'] ?? '',
            $trip['end_date'] ?? '',
            $e_idx + 1,
            $expense['expense_type'] ?? '',
            $expense['description'] ?? '',
            '$' . number_format($amount, 2),
            $expense['expense_date'] ?? '',
            $expense['receipt_number'] ?? '',
            $expense['reimbursable'] ?? '',
          ]);
        }
      }

      fputcsv($handle, []);
      fputcsv($handle, ['', '', '', '', '', '', 'GRAND TOTAL', '$' . number_format($grand_total, 2)]);
      fclose($handle);
    });

    $name = preg_replace('/[^a-z0-9]/i', '-', strtolower($traveler['full_name'] ?? 'traveler'));
    $filename = 'travel-reimbursement-' . $name . '-' . date('Y-m-d') . '.csv';

    $response->headers->set('Content-Type', 'text/csv; charset=utf-8');
    $response->headers->set('Content-Disposition', 'attachment; filename="' . $filename . '"');
    $response->headers->set('Pragma', 'no-cache');

    return $response;
  }

}
