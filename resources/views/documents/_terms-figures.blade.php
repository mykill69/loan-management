<table class="figures"><tr>
  <td class="hl"><div class="lbl">Monthly amortization</div><div class="val">{{ money($loan->monthly_amortization) }}</div></td>
  <td><div class="lbl">Principal</div><div class="val">{{ money($loan->principal) }}</div></td>
  <td><div class="lbl">Total interest</div><div class="val">{{ money($loan->total_interest) }}</div></td>
  <td><div class="lbl">Total payable</div><div class="val">{{ money($loan->total_payable) }}</div></td>
</tr></table>
