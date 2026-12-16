<x-app-layout>
  @php
  $editing = $complaints->exists;
  $customer = $complaints->customer;
  // Distributor login: the complaint is always its own
  $ownDistributor = isDistributorUser() ? $distributors->first() : null;
  $value = fn ($name, $saved = null) => old($name, $saved);
  @endphp
  <div class="row">
    <div class="col-md-12">
      <div class="card">
        <div class="card-header card-header-icon card-header-theme">
          <div class="card-icon">
            <i class="material-icons">report_problem</i>
          </div>
          <h4 class="card-title">
            {{ $editing ? trans('panel.global.edit') : trans('panel.global.create') }} {{ trans('panel.complaint.title_singular') }}
            @if(auth()->user()->can(['complaint_access']))
            <span class="pull-right">
              <a href="{{ url('complaints') }}" class="btn btn-info"><i class="material-icons">arrow_back</i>
                {{ trans('panel.complaint.title_singular') }} {{ trans('panel.global.list') }}</a>
            </span>
            @endif
          </h4>
        </div>

        <div class="card-body">
          @if($errors->any())
          <div class="alert alert-danger">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
              <i class="material-icons">close</i>
            </button>
            <ul class="mb-0">
              @foreach($errors->all() as $error)
              <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div>
          @endif
          @foreach(['message_success' => 'success', 'message_info' => 'info'] as $key => $tone)
          @if(session($key))
          <div class="alert alert-{{ $tone }}">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
              <i class="material-icons">close</i>
            </button>
            <span>{{ session($key) }}</span>
          </div>
          @endif
          @endforeach

          <form method="POST" action="{{ $editing ? route('complaints.update', $complaints->id) : route('complaints.store') }}"
            id="storeComplaintData" class="of-form" enctype="multipart/form-data">
            @csrf
            @if($editing)
            @method('PUT')
            @endif

            <section class="of-section">
              <h5 class="of-heading">Basic details</h5>
              <div class="of-grid">
                <div class="of-field">
                  <label for="part_no">Part number</label>
                  <input type="text" name="part_no" id="part_no" class="form-control" value="{{ $value('part_no', $complaints->part_number) }}" autocomplete="off">
                </div>
                <div class="of-field">
                  <label for="batch_no">Batch number</label>
                  <input type="text" name="batch_no" id="batch_no" class="form-control" value="{{ $value('batch_no', $complaints->batch_code) }}" autocomplete="off">
                </div>
                <div class="of-field">
                  @if($ownDistributor)
                  <span class="of-label">Distributor</span>
                  <div class="of-readonly">{{ $ownDistributor->trade_name ?: $ownDistributor->legal_name }} ({{ $ownDistributor->distributor_code }})</div>
                  <input type="hidden" name="distributor_id" value="{{ $ownDistributor->id }}">
                  @else
                  <label for="distributor_id">Distributor</label>
                  <select name="distributor_id" id="distributor_id" class="select2">
                    <option value="">Select distributor</option>
                    @foreach($distributors as $distributor)
                    <option value="{{ $distributor->id }}" {{ $value('distributor_id', $complaints->distributor_id) == $distributor->id ? 'selected' : '' }}>[{{ $distributor->distributor_code }}] {{ $distributor->trade_name ?: $distributor->legal_name }}</option>
                    @endforeach
                  </select>
                  @endif
                </div>
              </div>
            </section>

            <section class="of-section">
              <h5 class="of-heading">Customer details</h5>
              <div class="of-grid of-grid-4">
                <div class="of-field">
                  <label for="customer_number">Contact number <b>*</b></label>
                  <input type="tel" name="customer_number" id="customer_number" class="form-control cf-digits" inputmode="numeric" maxlength="10"
                    placeholder="10 digit mobile number" value="{{ $value('customer_number', $customer->customer_number ?? '') }}" autocomplete="off" required>
                  <small class="cf-hint" id="customer_hint" role="status">Saved customers fill in automatically.</small>
                </div>
                <div class="of-field">
                  <label for="customer_name">Customer name</label>
                  <input type="text" name="customer_name" id="customer_name" class="form-control" value="{{ $value('customer_name', $customer->customer_name ?? '') }}" autocomplete="off">
                </div>
                <div class="of-field">
                  <label for="whatsapp_number">WhatsApp number</label>
                  <input type="tel" name="whatsapp_number" id="whatsapp_number" class="form-control cf-digits" inputmode="numeric" maxlength="10"
                    value="{{ $value('whatsapp_number', $complaints->whatsapp_number) }}" autocomplete="off">
                  <label class="cf-check" for="same_as_contact">
                    <input type="checkbox" id="same_as_contact" name="same_as_contact" value="1" {{ $value('same_as_contact', $errors->any() ? 0 : $complaints->same_as_contact) ? 'checked' : '' }}>
                    Same as contact number
                  </label>
                </div>
                <div class="of-field">
                  <label for="customer_email">Email</label>
                  <input type="text" name="customer_email" id="customer_email" class="form-control" inputmode="email" value="{{ $value('customer_email', $customer->customer_email ?? '') }}" autocomplete="off">
                </div>
                <div class="of-field">
                  <label for="customer_pindcode">Pincode</label>
                  <select name="customer_pindcode" id="customer_pindcode" class="select2">
                    <option value="">Select pincode</option>
                    @foreach($pincodes as $pincode)
                    <option value="{{ $pincode->id }}" {{ $value('customer_pindcode') == $pincode->id ? 'selected' : '' }}>{{ $pincode->pincode }}</option>
                    @endforeach
                  </select>
                  <small class="cf-hint">Fills in the state, district and city.</small>
                </div>
                <div class="of-field">
                  <label for="customer_state">State <b>*</b></label>
                  <select name="customer_state" id="customer_state" class="select2" required>
                    <option value="">Select state</option>
                    @foreach($states as $state)
                    <option value="{{ $state->id }}">{{ $state->state_name }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="of-field">
                  <label for="customer_district">District <b>*</b></label>
                  <select name="customer_district" id="customer_district" class="select2" required>
                    <option value="">Select district</option>
                  </select>
                </div>
                <div class="of-field">
                  <label for="customer_city">City <b>*</b></label>
                  <select name="customer_city" id="customer_city" class="select2" required>
                    <option value="">Select city</option>
                  </select>
                </div>
                <div class="of-field">
                  <label for="customer_place">Place</label>
                  <input type="text" name="customer_place" id="customer_place" class="form-control" value="{{ $value('customer_place', $customer->customer_place ?? '') }}" autocomplete="off">
                </div>
                <div class="of-field cf-wide">
                  <label for="customer_address">Address</label>
                  <input type="text" name="customer_address" id="customer_address" class="form-control" value="{{ $value('customer_address', $customer->customer_address ?? '') }}" autocomplete="off">
                </div>
              </div>
            </section>

            <section class="of-section">
              <h5 class="of-heading">Complaint details</h5>
              <div class="of-grid of-grid-4">
                <div class="of-field">
                  <label for="complaint_type">Complaint type <b>*</b></label>
                  <select name="complaint_type" id="complaint_type" class="select2" required>
                    <option value="">Select complaint type</option>
                    @foreach($complaint_types as $complaint_type)
                    <option value="{{ $complaint_type->id }}" {{ $value('complaint_type', $complaints->complaint_type) == $complaint_type->id ? 'selected' : '' }}>{{ $complaint_type->name }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="of-field cf-wide">
                  <label for="description">Description / CRM remark</label>
                  <textarea name="description" id="description" class="form-control" rows="4" placeholder="What is the problem?">{{ $value('description', $complaints->description) }}</textarea>
                </div>
              </div>
              <div class="of-grid of-grid-2 cf-files">
                <div class="of-field">
                  <span class="of-label">Attachment</span>
                  <div class="cf-box">
                    <input type="file" name="file" id="fileInput" class="cf-file" accept=".jpg,.jpeg,.png,.pdf">
                    <label for="fileInput" class="of-add"><i class="material-icons">attach_file</i> <span>Choose file</span></label>
                    <span class="cf-note" id="file_note">JPG, PNG or PDF</span>
                    <button type="button" class="of-remove" id="file_remove" title="Remove file" aria-label="Remove file" hidden><i class="material-icons">delete_outline</i></button>
                    <img id="file_preview" class="cf-preview" alt="Selected photo" hidden>
                  </div>
                  @if($editing && $complaints->attachment_file)
                  <a href="{{ asset('storage/' . $complaints->attachment_file) }}" target="_blank">View saved attachment</a>
                  @endif
                </div>
                <div class="of-field">
                  <span class="of-label">Voice note</span>
                  <div class="cf-box">
                    <input type="file" name="voice_note_file" id="voice_note_file" hidden>
                    <button type="button" class="of-add" id="voice_toggle"><i class="material-icons">mic</i> <span>Start recording</span></button>
                    <span class="cf-note" id="voice_note" role="status">Record the problem in the customer's words</span>
                    <button type="button" class="of-remove" id="voice_remove" title="Remove voice note" aria-label="Remove voice note" hidden><i class="material-icons">delete_outline</i></button>
                    <audio id="voice_preview" controls hidden></audio>
                  </div>
                </div>
              </div>
            </section>

            <div class="of-actions">
              <a href="{{ url('complaints') }}" class="btn of-cancel">Cancel</a>
              <button type="submit" class="btn btn-theme" id="submit-btn">{{ $editing ? 'Update' : 'Submit' }} Complaint</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>

  <script>
    $(function() {
      $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });
      var $form = $('#storeComplaintData');

      // Look of every open dropdown on this form (it is drawn outside the form)
      $form.on('select2:open', 'select', function() {
        $(this).data('select2').$dropdown.find('.select2-dropdown').addClass('of-drop')
          .find('.select2-search__field').attr('placeholder', 'Search');
      });

      $('.cf-digits').on('input', function() {
        this.value = this.value.replace(/\D/g, '').slice(0, 10);
      });

      /* ---------- state, district, city ---------- */
      // Sets a dropdown without running its change handler below
      function choose(select, id) {
        var $select = $(select).val(id ? String(id) : '');
        if ($select.val() === null) $select.val('');
        $select.trigger('change.select2');
        if ($select.hasClass('of-error')) $select.valid();
      }
      function fill(select, rows, nameKey) {
        var $select = $(select);
        $select.find('option[value!=""]').remove();
        $.each(rows || [], function(i, row) { $select.append(new Option(row[nameKey], row.id)); });
      }
      var placeRun = 0; // an answer that comes late must not undo a newer choice
      function setPlace(stateId, districtId, cityId) {
        var run = ++placeRun;
        choose('#customer_state', stateId);
        fill('#customer_district', []);
        fill('#customer_city', []);
        choose('#customer_district', '');
        choose('#customer_city', '');
        if (!stateId) return;
        $.post("{{ url('getDistrict') }}", { state_id: stateId }, function(districts) {
          if (run !== placeRun) return;
          fill('#customer_district', districts, 'district_name');
          choose('#customer_district', districtId);
          if (districtId) setCity(districtId, cityId, run);
        }, 'json');
      }
      function setCity(districtId, cityId, run) {
        $.post("{{ url('getCity') }}", { district_id: districtId }, function(cities) {
          if (run !== placeRun) return;
          fill('#customer_city', cities, 'city_name');
          choose('#customer_city', cityId);
        }, 'json');
      }
      // Chosen by hand: an earlier pincode no longer fits
      $('#customer_state').on('change', function() {
        choose('#customer_pindcode', '');
        setPlace(this.value);
      });
      $('#customer_district').on('change', function() {
        var run = ++placeRun;
        choose('#customer_pindcode', '');
        fill('#customer_city', []);
        choose('#customer_city', '');
        if (this.value) setCity(this.value, '', run);
      });
      $('#customer_pindcode').on('change', function() {
        var pincode = this.value;
        if (!pincode) return;
        $.post("{{ url('getAddressData') }}", { pincode_id: pincode }, function(place) {
          if ($('#customer_pindcode').val() === pincode && place.state_id) setPlace(place.state_id, place.district_id, place.city_id);
        }, 'json');
      });

      /* ---------- customer ---------- */
      var hintText = $('#customer_hint').text();
      var lookedUp = null, filled = false; // filled: the details came from a saved customer
      function hint(text, tone) { $('#customer_hint').text(text).attr('data-tone', tone || ''); }
      function showCustomer(customer) {
        $.each(['customer_name', 'customer_email', 'customer_address', 'customer_place'], function(i, name) {
          $('#' + name).val(customer[name] || '');
        });
        if (!$('#same_as_contact').prop('checked')) $('#whatsapp_number').val(customer.whatsapp_number || '');
        choose('#customer_pindcode', customer.customer_pindcode);
        setPlace(customer.state_id, customer.district_id, customer.city_id);
      }
      function findCustomer() {
        var number = $('#customer_number').val();
        if (number === lookedUp) return;
        lookedUp = number;
        if (filled) { // another number: the previous customer's details do not belong to it
          filled = false;
          showCustomer({});
        }
        if (number.length !== 10) return hint(hintText);
        hint('Checking…');
        $.post("{{ url('getEndUserData') }}", { customer_number: number }, function(res) {
          if (number !== lookedUp) return;
          if (res.status !== true) return hint('New customer, fill in the details');
          filled = true;
          showCustomer(res.data);
          hint('Saved customer, details filled in', 'ok');
        }, 'json').fail(function() {
          if (number === lookedUp) hint('Could not check this number. Please fill in the details.');
        });
      }
      function copyNumber() {
        var same = $('#same_as_contact').prop('checked');
        $('#whatsapp_number').prop('readonly', same);
        if (same) $('#whatsapp_number').val($('#customer_number').val());
      }
      $('#customer_number').on('input change', function() { copyNumber(); findCustomer(); });
      $('#same_as_contact').on('change', function() {
        if (!this.checked) $('#whatsapp_number').val('');
        copyNumber();
      });
      copyNumber();
      @if($errors->any())
      // the form came back with an error: keep what was typed
      lookedUp = $('#customer_number').val();
      setPlace(@json(old('customer_state')), @json(old('customer_district')), @json(old('customer_city')));
      @else
      if ($('#customer_number').val()) findCustomer();
      @endif

      /* ---------- attachment ---------- */
      var fileNote = $('#file_note').text();
      $('#fileInput').on('change', function() {
        var file = this.files[0], $preview = $('#file_preview');
        if ($preview.attr('src')) URL.revokeObjectURL($preview.attr('src'));
        var photo = file && file.type.indexOf('image/') === 0;
        if (photo) $preview.attr('src', URL.createObjectURL(file)); else $preview.removeAttr('src');
        $preview.prop('hidden', !photo);
        $('#file_note').text(file ? file.name : fileNote);
        $('#file_remove').prop('hidden', !file);
        $('label[for="fileInput"] span').text(file ? 'Change file' : 'Choose file');
      });
      $('#file_remove').on('click', function() { $('#fileInput').val('').trigger('change'); });

      /* ---------- voice note ---------- */
      var voiceNote = $('#voice_note').text();
      var recorder = null, seconds = 0, ticker = null;
      function clock() { return Math.floor(seconds / 60) + ':' + String(seconds % 60).padStart(2, '0'); }
      function voiceState(recording, text, hasFile) {
        $('#voice_toggle').toggleClass('cf-recording', recording).find('i').text(recording ? 'stop' : 'mic');
        $('#voice_toggle span').text(recording ? 'Stop recording' : (hasFile ? 'Record again' : 'Start recording'));
        $('#voice_note').text(text);
        $('#voice_remove, #voice_preview').prop('hidden', !hasFile);
      }
      function clearVoice() {
        var $audio = $('#voice_preview');
        if ($audio.attr('src')) URL.revokeObjectURL($audio.attr('src'));
        $audio.removeAttr('src');
        $('#voice_note_file').val('');
      }
      function startVoice() {
        if (!navigator.mediaDevices || !window.MediaRecorder) return voiceState(false, 'This browser cannot record voice', false);
        $('#voice_toggle').prop('disabled', true); // until the microphone is allowed or refused
        navigator.mediaDevices.getUserMedia({ audio: true }).then(function(stream) {
          var chunks = [];
          clearVoice();
          recorder = new MediaRecorder(stream);
          recorder.ondataavailable = function(e) { chunks.push(e.data); };
          recorder.onstop = function() {
            clearInterval(ticker);
            stream.getTracks().forEach(function(track) { track.stop(); }); // switch the microphone off
            var type = recorder.mimeType || 'audio/webm';
            var file = new File(chunks, 'voice-note.' + (type.indexOf('mp4') > -1 ? 'mp4' : 'webm'), { type: type });
            recorder = null;
            var transfer = new DataTransfer();
            transfer.items.add(file);
            $('#voice_note_file')[0].files = transfer.files;
            $('#voice_preview').attr('src', URL.createObjectURL(file));
            voiceState(false, clock() + ' recorded', true);
          };
          recorder.start();
          seconds = 0;
          voiceState(true, 'Recording ' + clock(), false);
          ticker = setInterval(function() { seconds++; $('#voice_note').text('Recording ' + clock()); }, 1000);
        }).catch(function() {
          voiceState(false, 'Microphone is blocked. Allow it in the browser and try again.', !!$('#voice_note_file')[0].files.length);
        }).then(function() { $('#voice_toggle').prop('disabled', false); });
      }
      $('#voice_toggle').on('click', function() { if (recorder) recorder.stop(); else startVoice(); });
      $('#voice_remove').on('click', function() { clearVoice(); voiceState(false, voiceNote, false); });

      /* ---------- submit ---------- */
      $form.validate({
        errorElement: 'small',
        errorClass: 'of-error',
        rules: { customer_number: { required: true, minlength: 10, maxlength: 10 } },
        messages: {
          customer_number: {
            required: 'Enter the contact number',
            minlength: 'Contact number must be 10 digits',
            maxlength: 'Contact number must be 10 digits'
          },
          customer_state: 'Select the state',
          customer_district: 'Select the district',
          customer_city: 'Select the city',
          complaint_type: 'Select the complaint type'
        },
        errorPlacement: function($error, $field) { $error.appendTo($field.closest('.of-field')); },
        submitHandler: function(form) {
          if (recorder) {
            $('#voice_note').text('Please stop the recording first');
            $('#voice_toggle').trigger('focus');
            return;
          }
          $('#submit-btn').prop('disabled', true).text('Saving…'); // one complaint per click
          form.submit();
        }
      });
      $form.on('input change', ':input.of-error', function() { $(this).valid(); });
      // Back button: the browser may bring the page back as it was left
      $(window).on('pageshow', function(e) {
        if (e.originalEvent.persisted) $('#submit-btn').prop('disabled', false).text(@json(($editing ? 'Update' : 'Submit') . ' Complaint'));
      });
    });
  </script>
</x-app-layout>
