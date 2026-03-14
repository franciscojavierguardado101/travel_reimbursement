(function ($, Drupal) {
    'use strict';
  
    var IRS_RATE = 0.70;
  
    Drupal.behaviors.travelReimbursement = {
      attach: function (context, settings) {
  
        // Mileage auto-calculator
        $(context).find('.tr-miles-input').once('tr-mileage').each(function () {
          var $milesInput = $(this);
          var tripIndex = $milesInput.data('trip');
          var $result = $(context).find('.tr-mileage-result[data-trip="' + tripIndex + '"]');
  
          function calcMileage() {
            var miles = parseFloat($milesInput.val()) || 0;
            var reimbursement = miles * IRS_RATE;
            $result.val(reimbursement > 0 ? '$' + reimbursement.toFixed(2) + ' (' + miles + ' mi × $' + IRS_RATE + ')' : '');
          }
  
          $milesInput.on('input keyup change', calcMileage);
        });
  
      }
    };
  
  })(jQuery, Drupal);
  