

    var $TABLE = $('#table');
    var $EXPORT = $('#export');

    $('#table-add').click(function () {
        var $clone = $TABLE.find('tbody>tr.hide').clone(true).removeClass('hide');
        $TABLE.find('table').append($clone);

        // $('.js-example-basic-single').select2();
    });

    $('.table-remove').click(function () {
        $(this).parents('tr').detach();
    });

    $('.table-up').click(function () {
        var $row = $(this).parents('tr');
        if ($row.index() === 1) return; // Don't go above the header
        $row.prev().before($row.get(0));
    });

    $('.table-down').click(function () {
        var $row = $(this).parents('tr');
        $row.next().after($row.get(0));
    });

    // A few jQuery helpers for exporting only
    jQuery.fn.pop = [].pop;
    jQuery.fn.shift = [].shift;

    $('.description').click(function () {
        if ($('#vehicle1').is(':checked') == true) {
            var text = $('textarea#message_area').val();
            text = text.replace(/\n/g, "<br />");
            $(this).html(text);
        }
    });

    function update_table()
    {
        var $rows = $TABLE.find('tr:not(:hidden)');
        var headers = [];
        var data = [];

        // Get the headers (add special header logic here)
        $($rows.shift()).find('th:not(:empty)').each(function () {
            headers.push($(this).text().toLowerCase());
        });

        // Turn all existing rows into a loopable array
        $rows.each(function () {
            var $td = $(this).find('td');
        var h = {};

        // Use the headers from earlier to name our hash keys
        headers.forEach(function (header, i) {
            if(header!="account") {
                h[header] = $td.eq(i+1).text();
            }
            });
            data.push(h);
        });

        data.push({"debit":debitsum},{"credit":creditsum});
        // Output the result
        $('#tabledata').val(JSON.stringify(data));

    }
    $('.table').focusout(function () {
        update_table();
    });

    var debitsum =0;
    var creditsum = 0;

    function debittotal () {
        var sum = 0.00;

        // iterate through each td based on class and add the values
        $(".debitamount").each(function() {
            var value = $(this)[0].innerText;
            // add only if the value is number
            if((value != "\n") && (value.length > 0) && (!isNaN(parseFloat(value)))) {
                $(this).closest('tr')[0].getElementsByClassName('creditamount')[0].innerText = "";
                sum += parseFloat(value);

            }
        });
        $('#debitsubtotal').html(sum.toFixed(2));
        $('#debittotal').html(sum.toFixed(2));
        debitsum = sum;
        if(debitsum != creditsum) {
            $('#outby').html((debitsum-creditsum).toFixed(2));
            $('.border-none').css({"display":"table-row"});
        } else {
            $('.border-none').css({"display":"none"});
        }
    }

    function credittotal () {
        var sum1 = 0.00;
        // iterate through each td based on class and add the values
        $(".creditamount").each(function() {
            var value = $(this)[0].innerText;
            // add only if the value is number
            if((value != "\n") && (value.length > 0) && (!isNaN(parseFloat(value)))) {
                $(this).closest('tr')[0].getElementsByClassName('debitamount')[0].innerText = "";
                sum1 += parseFloat(value);
            }
        });
        $('#creditsubtotal').html(sum1.toFixed(2));
        $('#credittotal').html(sum1.toFixed(2));
        creditsum = sum1;
        if( creditsum != debitsum) {
            $('#outby').html((debitsum-creditsum).toFixed(2));
            $('.border-none').css({"display":"table-row"});
        } else {
            $('.border-none').css({"display":"none"});
        }
    }

    $('.debitamount').focusout(function () {
        debittotal();
        credittotal();
    });

    $('.creditamount').focusout(function () {
        credittotal();
        debittotal();
    });

    function update_account_select()
    {
    }

    $('.account select').on('change', function () {
        update_account_select();
    });

    $('textarea#message_area').on('keyup', function () {
        var maxlen = $(this).attr('rows');
        var rows = document.querySelector('textarea#message_area').value.split("\n").length;
        if (rows > (maxlen)) {
            $('textarea#message_area').attr('rows', 6)
        }
        else {
            $('#textarea_message').text('');
        }
    });

    $( "#form1" ).submit(function( event ) {
      update_account_select();
      update_table();
    });
    credittotal();
    debittotal();
