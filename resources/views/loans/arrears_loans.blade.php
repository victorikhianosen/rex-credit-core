@extends('layouts.admin')

@section('page-title')
{{__('Home Branch')}}
@endsection


@push('page-script')
<link rel="stylesheet" type="text/css" href="/css/jquery.datepick_v2.css">
<script type="text/javascript" src="/include/js/jquery.plugin.js"></script>
<script type="text/javascript" src="/include/js/jquery.datepick.min.js"></script>
<script type="text/javascript" src="/include/js/jquery.numeric.js"></script>
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.css" />

<script type="text/javascript" src="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.js"></script>

@endpush


@section('content')

<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    @include('partials.search_bar')
    <!-- Content Header (Page header) -->
    <section class="content-header">
        <h1>Loans in Arrears</h1>
    </section>

    <!-- Main content -->
    <section class="content">
        <p>Loans that are overdue but have not missed a repayment. Once a loan becomes overdue, it will be marked as <b>Missed Repayment</b> status. If a part-payment has been received for last collection date and loan is overdue and not expired, it will be converted into <b>Arrears</b> status.</p>
        <script>
            $(document).ready(function() {
                $(".slidingDiv").hide();
                $('.show_hide').click(function(e) {
                    $(".slidingDiv").slideToggle("fast");
                    var val = $(this).text() == "Click here to Hide" ? "Click here to Show" : "Click here to Hide";
                    $(this).hide().text(val).fadeIn("fast");
                    e.preventDefault();
                });

            });
        </script>
        <p><mark><b>Advanced Search: <a href="#" class="show_hide">Click here to Show</a></b></mark></p>
        <div class="box box-success">
            <form id="filter-form" action="/loans/arrears_loans" class="form-horizontal" method="get" enctype="multipart/form-data">
                <input type="hidden" name="search_post" value="1">
                <div class="box-body">
                    <div class="row">
                        <label for="inputOverdueDays" class="col-sm-4 control-label">Overdue By</label>
                        <div class="col-xs-4">
                            <select class="form-control" name="overdue_days" id="overdue_days">
                                <option value="1">1 day</option>
                                <option value="2">2 days</option>
                                <option value="3">3 days</option>
                                <option value="4">4 days</option>
                                <option value="5">5 days</option>
                                <option value="6">6 days</option>
                                <option value="7">7 days</option>
                                <option value="8">8 days</option>
                                <option value="9">9 days</option>
                                <option value="10">10 days</option>
                                <option value="11">11 days</option>
                                <option value="12">12 days</option>
                                <option value="13">13 days</option>
                                <option value="14">14 days</option>
                                <option value="15">15 days</option>
                                <option value="16">16 days</option>
                                <option value="17">17 days</option>
                                <option value="18">18 days</option>
                                <option value="19">19 days</option>
                                <option value="20">20 days</option>
                                <option value="21">21 days</option>
                                <option value="22">22 days</option>
                                <option value="23">23 days</option>
                                <option value="24">24 days</option>
                                <option value="25">25 days</option>
                                <option value="26">26 days</option>
                                <option value="27">27 days</option>
                                <option value="28">28 days</option>
                                <option value="29">29 days</option>
                                <option value="30">30 days</option>
                                <option value="31">31 days</option>
                                <option value="32">32 days</option>
                                <option value="33">33 days</option>
                                <option value="34">34 days</option>
                                <option value="35">35 days</option>
                                <option value="36">36 days</option>
                                <option value="37">37 days</option>
                                <option value="38">38 days</option>
                                <option value="39">39 days</option>
                                <option value="40">40 days</option>
                                <option value="41">41 days</option>
                                <option value="42">42 days</option>
                                <option value="43">43 days</option>
                                <option value="44">44 days</option>
                                <option value="45">45 days</option>
                                <option value="46">46 days</option>
                                <option value="47">47 days</option>
                                <option value="48">48 days</option>
                                <option value="49">49 days</option>
                                <option value="50">50 days</option>
                                <option value="51">51 days</option>
                                <option value="52">52 days</option>
                                <option value="53">53 days</option>
                                <option value="54">54 days</option>
                                <option value="55">55 days</option>
                                <option value="56">56 days</option>
                                <option value="57">57 days</option>
                                <option value="58">58 days</option>
                                <option value="59">59 days</option>
                                <option value="60">60 days</option>
                                <option value="61">61 days</option>
                                <option value="62">62 days</option>
                                <option value="63">63 days</option>
                                <option value="64">64 days</option>
                                <option value="65">65 days</option>
                                <option value="66">66 days</option>
                                <option value="67">67 days</option>
                                <option value="68">68 days</option>
                                <option value="69">69 days</option>
                                <option value="70">70 days</option>
                                <option value="71">71 days</option>
                                <option value="72">72 days</option>
                                <option value="73">73 days</option>
                                <option value="74">74 days</option>
                                <option value="75">75 days</option>
                                <option value="76">76 days</option>
                                <option value="77">77 days</option>
                                <option value="78">78 days</option>
                                <option value="79">79 days</option>
                                <option value="80">80 days</option>
                                <option value="81">81 days</option>
                                <option value="82">82 days</option>
                                <option value="83">83 days</option>
                                <option value="84">84 days</option>
                                <option value="85">85 days</option>
                                <option value="86">86 days</option>
                                <option value="87">87 days</option>
                                <option value="88">88 days</option>
                                <option value="89">89 days</option>
                                <option value="90">90 days</option>
                                <option value="91">91 days</option>
                                <option value="92">92 days</option>
                                <option value="93">93 days</option>
                                <option value="94">94 days</option>
                                <option value="95">95 days</option>
                                <option value="96">96 days</option>
                                <option value="97">97 days</option>
                                <option value="98">98 days</option>
                                <option value="99">99 days</option>
                                <option value="100">100 days</option>
                                <option value="101">101 days</option>
                                <option value="102">102 days</option>
                                <option value="103">103 days</option>
                                <option value="104">104 days</option>
                                <option value="105">105 days</option>
                                <option value="106">106 days</option>
                                <option value="107">107 days</option>
                                <option value="108">108 days</option>
                                <option value="109">109 days</option>
                                <option value="110">110 days</option>
                                <option value="111">111 days</option>
                                <option value="112">112 days</option>
                                <option value="113">113 days</option>
                                <option value="114">114 days</option>
                                <option value="115">115 days</option>
                                <option value="116">116 days</option>
                                <option value="117">117 days</option>
                                <option value="118">118 days</option>
                                <option value="119">119 days</option>
                                <option value="120">120 days</option>
                                <option value="121">121 days</option>
                                <option value="122">122 days</option>
                                <option value="123">123 days</option>
                                <option value="124">124 days</option>
                                <option value="125">125 days</option>
                                <option value="126">126 days</option>
                                <option value="127">127 days</option>
                                <option value="128">128 days</option>
                                <option value="129">129 days</option>
                                <option value="130">130 days</option>
                                <option value="131">131 days</option>
                                <option value="132">132 days</option>
                                <option value="133">133 days</option>
                                <option value="134">134 days</option>
                                <option value="135">135 days</option>
                                <option value="136">136 days</option>
                                <option value="137">137 days</option>
                                <option value="138">138 days</option>
                                <option value="139">139 days</option>
                                <option value="140">140 days</option>
                                <option value="141">141 days</option>
                                <option value="142">142 days</option>
                                <option value="143">143 days</option>
                                <option value="144">144 days</option>
                                <option value="145">145 days</option>
                                <option value="146">146 days</option>
                                <option value="147">147 days</option>
                                <option value="148">148 days</option>
                                <option value="149">149 days</option>
                                <option value="150">150 days</option>
                                <option value="151">151 days</option>
                                <option value="152">152 days</option>
                                <option value="153">153 days</option>
                                <option value="154">154 days</option>
                                <option value="155">155 days</option>
                                <option value="156">156 days</option>
                                <option value="157">157 days</option>
                                <option value="158">158 days</option>
                                <option value="159">159 days</option>
                                <option value="160">160 days</option>
                                <option value="161">161 days</option>
                                <option value="162">162 days</option>
                                <option value="163">163 days</option>
                                <option value="164">164 days</option>
                                <option value="165">165 days</option>
                                <option value="166">166 days</option>
                                <option value="167">167 days</option>
                                <option value="168">168 days</option>
                                <option value="169">169 days</option>
                                <option value="170">170 days</option>
                                <option value="171">171 days</option>
                                <option value="172">172 days</option>
                                <option value="173">173 days</option>
                                <option value="174">174 days</option>
                                <option value="175">175 days</option>
                                <option value="176">176 days</option>
                                <option value="177">177 days</option>
                                <option value="178">178 days</option>
                                <option value="179">179 days</option>
                                <option value="180">180 days</option>
                                <option value="181">181 days</option>
                                <option value="182">182 days</option>
                                <option value="183">183 days</option>
                                <option value="184">184 days</option>
                                <option value="185">185 days</option>
                                <option value="186">186 days</option>
                                <option value="187">187 days</option>
                                <option value="188">188 days</option>
                                <option value="189">189 days</option>
                                <option value="190">190 days</option>
                                <option value="191">191 days</option>
                                <option value="192">192 days</option>
                                <option value="193">193 days</option>
                                <option value="194">194 days</option>
                                <option value="195">195 days</option>
                                <option value="196">196 days</option>
                                <option value="197">197 days</option>
                                <option value="198">198 days</option>
                                <option value="199">199 days</option>
                                <option value="200">200 days</option>
                                <option value="201">201 days</option>
                                <option value="202">202 days</option>
                                <option value="203">203 days</option>
                                <option value="204">204 days</option>
                                <option value="205">205 days</option>
                                <option value="206">206 days</option>
                                <option value="207">207 days</option>
                                <option value="208">208 days</option>
                                <option value="209">209 days</option>
                                <option value="210">210 days</option>
                                <option value="211">211 days</option>
                                <option value="212">212 days</option>
                                <option value="213">213 days</option>
                                <option value="214">214 days</option>
                                <option value="215">215 days</option>
                                <option value="216">216 days</option>
                                <option value="217">217 days</option>
                                <option value="218">218 days</option>
                                <option value="219">219 days</option>
                                <option value="220">220 days</option>
                                <option value="221">221 days</option>
                                <option value="222">222 days</option>
                                <option value="223">223 days</option>
                                <option value="224">224 days</option>
                                <option value="225">225 days</option>
                                <option value="226">226 days</option>
                                <option value="227">227 days</option>
                                <option value="228">228 days</option>
                                <option value="229">229 days</option>
                                <option value="230">230 days</option>
                                <option value="231">231 days</option>
                                <option value="232">232 days</option>
                                <option value="233">233 days</option>
                                <option value="234">234 days</option>
                                <option value="235">235 days</option>
                                <option value="236">236 days</option>
                                <option value="237">237 days</option>
                                <option value="238">238 days</option>
                                <option value="239">239 days</option>
                                <option value="240">240 days</option>
                                <option value="241">241 days</option>
                                <option value="242">242 days</option>
                                <option value="243">243 days</option>
                                <option value="244">244 days</option>
                                <option value="245">245 days</option>
                                <option value="246">246 days</option>
                                <option value="247">247 days</option>
                                <option value="248">248 days</option>
                                <option value="249">249 days</option>
                                <option value="250">250 days</option>
                                <option value="251">251 days</option>
                                <option value="252">252 days</option>
                                <option value="253">253 days</option>
                                <option value="254">254 days</option>
                                <option value="255">255 days</option>
                                <option value="256">256 days</option>
                                <option value="257">257 days</option>
                                <option value="258">258 days</option>
                                <option value="259">259 days</option>
                                <option value="260">260 days</option>
                                <option value="261">261 days</option>
                                <option value="262">262 days</option>
                                <option value="263">263 days</option>
                                <option value="264">264 days</option>
                                <option value="265">265 days</option>
                                <option value="266">266 days</option>
                                <option value="267">267 days</option>
                                <option value="268">268 days</option>
                                <option value="269">269 days</option>
                                <option value="270">270 days</option>
                                <option value="271">271 days</option>
                                <option value="272">272 days</option>
                                <option value="273">273 days</option>
                                <option value="274">274 days</option>
                                <option value="275">275 days</option>
                                <option value="276">276 days</option>
                                <option value="277">277 days</option>
                                <option value="278">278 days</option>
                                <option value="279">279 days</option>
                                <option value="280">280 days</option>
                                <option value="281">281 days</option>
                                <option value="282">282 days</option>
                                <option value="283">283 days</option>
                                <option value="284">284 days</option>
                                <option value="285">285 days</option>
                                <option value="286">286 days</option>
                                <option value="287">287 days</option>
                                <option value="288">288 days</option>
                                <option value="289">289 days</option>
                                <option value="290">290 days</option>
                                <option value="291">291 days</option>
                                <option value="292">292 days</option>
                                <option value="293">293 days</option>
                                <option value="294">294 days</option>
                                <option value="295">295 days</option>
                                <option value="296">296 days</option>
                                <option value="297">297 days</option>
                                <option value="298">298 days</option>
                                <option value="299">299 days</option>
                                <option value="300">300 days</option>
                                <option value="301">301 days</option>
                                <option value="302">302 days</option>
                                <option value="303">303 days</option>
                                <option value="304">304 days</option>
                                <option value="305">305 days</option>
                                <option value="306">306 days</option>
                                <option value="307">307 days</option>
                                <option value="308">308 days</option>
                                <option value="309">309 days</option>
                                <option value="310">310 days</option>
                                <option value="311">311 days</option>
                                <option value="312">312 days</option>
                                <option value="313">313 days</option>
                                <option value="314">314 days</option>
                                <option value="315">315 days</option>
                                <option value="316">316 days</option>
                                <option value="317">317 days</option>
                                <option value="318">318 days</option>
                                <option value="319">319 days</option>
                                <option value="320">320 days</option>
                                <option value="321">321 days</option>
                                <option value="322">322 days</option>
                                <option value="323">323 days</option>
                                <option value="324">324 days</option>
                                <option value="325">325 days</option>
                                <option value="326">326 days</option>
                                <option value="327">327 days</option>
                                <option value="328">328 days</option>
                                <option value="329">329 days</option>
                                <option value="330">330 days</option>
                                <option value="331">331 days</option>
                                <option value="332">332 days</option>
                                <option value="333">333 days</option>
                                <option value="334">334 days</option>
                                <option value="335">335 days</option>
                                <option value="336">336 days</option>
                                <option value="337">337 days</option>
                                <option value="338">338 days</option>
                                <option value="339">339 days</option>
                                <option value="340">340 days</option>
                                <option value="341">341 days</option>
                                <option value="342">342 days</option>
                                <option value="343">343 days</option>
                                <option value="344">344 days</option>
                                <option value="345">345 days</option>
                                <option value="346">346 days</option>
                                <option value="347">347 days</option>
                                <option value="348">348 days</option>
                                <option value="349">349 days</option>
                                <option value="350">350 days</option>
                                <option value="351">351 days</option>
                                <option value="352">352 days</option>
                                <option value="353">353 days</option>
                                <option value="354">354 days</option>
                                <option value="355">355 days</option>
                                <option value="356">356 days</option>
                                <option value="357">357 days</option>
                                <option value="358">358 days</option>
                                <option value="359">359 days</option>
                                <option value="360">360 days</option>
                            </select>
                        </div>

                        <div class="col-xs-1">
                            <span class="input-group-btn">
                                <button type="submit" class="btn bg-olive btn-flat">Search!</button>
                            </span>

                            <span class="input-group-btn">
                                <button type="button" class="btn bg-purple  btn-flat" onClick="parent.location='/loans/arrears_loans'">Reset!</button>
                            </span>
                        </div>
                    </div>
                    <div class="slidingDiv" style="display: none;">
                        <div class="box-body">
                            <div class="row">
                                <div class="col-xs-6">
                                    <input type="text" name="loan_borrower_name" class="form-control" id="inputLoanBorrowerName" placeholder="Borrower Name or Business Name" value="">
                                </div>
                                <div class="col-xs-6">
                                    <input type="text" name="loan_application_id" class="form-control" id="inputLoanApplicationId" placeholder="Loan#" value="">
                                </div>
                            </div>
                        </div><!-- /.box-body -->

                        <div class="box-body">
                            <div class="row">
                                <div class="col-xs-6">
                                    <select class="form-control loan_product_id_select" name="loan_product_id[]" id="inputProductId" multiple="multiple" style="width: 100%;">
                                        <option value="237587">Business Loan</option>
                                        <option value="239711">Loan@work</option>
                                        <option value="239710">Micro Loan</option>
                                        <option value="237586">Personal</option>
                                        <option value="237588">Staff</option>
                                        <option value="239709">Supplier Financing/ LPO/POF</option>
                                    </select>
                                </div>
                                <div class="col-xs-6">
                                    <select class="form-control collector_access_id_select" name="collector_access_id[]" id="inputStaffId" multiple="multiple" style="width: 100%;">
                                        <option value="82006">REXCREDIT LIMITED
                                        </option>
                                    </select>
                                </div>
                            </div>
                        </div><!-- /.box-body -->
                        <div class="box-body">
                            <div class="row">
                                <div class="col-xs-3">
                                    <script>
                                        $(function() {
                                            $('#inputLoanSearchFromDate,#inputLoanSearchToDate').datepick({
                                                onSelect: customRange,
                                                showTrigger: '#calImg',
                                                dateFormat: 'dd/mm/yyyy'
                                            });

                                            function customRange(dates) {
                                                if (this.id == 'inputLoanSearchFromDate') {
                                                    $('#inputLoanSearchToDate').datepick('option', 'minDate', dates[0] || null);
                                                } else {
                                                    $('#inputLoanSearchFromDate').datepick('option', 'maxDate', dates[0] || null);
                                                }
                                            }
                                        });
                                    </script>
                                    <input type="text" name="loan_search_from_date" class="form-control" id="inputLoanSearchFromDate" placeholder="From Date: dd/mm/yyyy" value="" onclick="setSens('inputLoanSearchToDate', 'max');">
                                </div>
                                <div class="col-xs-3">
                                    <input type="text" name="loan_search_to_date" class="form-control" id="inputLoanSearchToDate" placeholder="To Date: dd/mm/yyyy" value="" onclick="setSens('inputLoanSearchFromDate', 'min');">
                                </div>

                                <div class="col-xs-6">
                                    <select class="form-control collateral_status_id_select" name="collateral_status_id[]" id="inputCollateralStatusId" multiple="multiple" style="width: 100%;">
                                        <option value="1">Deposited into Branch</option>
                                        <option value="2">Collateral with Borrower</option>
                                        <option value="3">Returned to Borrower</option>
                                        <option value="6">Repossession Initiated</option>
                                        <option value="7">Repossesed</option>
                                        <option value="8">Under Auction</option>
                                        <option value="4">Sold</option>
                                        <option value="5">Lost</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row">
                                <div class=col-xs-6 pull-right">
                                    <label>
                                        <input type="radio" name="loan_search_date_type" id="inputLoanSearchTypeDate" value="released" checked>
                                        Released &nbsp;&nbsp;
                                    </label>
                                    <label>
                                        <input type="radio" name="loan_search_date_type" id="inputLoanSearchTypeDate" value="maturity">
                                        Maturity
                                    </label>
                                </div>
                            </div>
                        </div><!-- /.box-body -->
                        <div class="box-body"><b>Borrowers Custom Fields:</b><br>
                            <div class="row">
                                <div class="col-xs-6">
                                    <input type="text" name="custom_field_20078" placeholder="Amount Requested" class="form-control" id="inputCustom20078" value="">
                                </div>
                                <div class="col-xs-6">
                                    <input type="text" name="custom_field_20086" placeholder="Salary Bank" class="form-control" id="inputCustom20086" value="">
                                </div>
                            </div><br>
                            <div class="row">
                                <div class="col-xs-6">
                                    <input type="text" name="custom_field_20076" placeholder="Employer" class="form-control" id="inputCustom20076" value="">
                                </div>
                                <div class="col-xs-6">
                                    <input type="text" name="custom_field_20066" placeholder="IPPIS" class="form-control" id="inputCustom20066" value="">
                                </div>
                            </div><br>
                            <div class="row">
                                <div class="col-xs-6">
                                    <input type="text" name="custom_field_20077" placeholder="Last Month Net Pay" class="form-control" id="inputCustom20077" value="">
                                </div>
                                <div class="col-xs-6">
                                    <input type="text" name="custom_field_20079" placeholder="Loan Purpose" class="form-control" id="inputCustom20079" value="">
                                </div>
                            </div><br>
                            <div class="row">
                                <div class="col-xs-6">
                                    <input type="text" name="custom_field_20074" placeholder="Next Of Kin Address" class="form-control" id="inputCustom20074" value="">
                                </div>
                                <div class="col-xs-6">
                                    <input type="text" name="custom_field_20085" placeholder="Salary Account Number" class="form-control" id="inputCustom20085" value="">
                                </div>
                            </div><br>
                            <div class="row">
                                <div class="col-xs-6">
                                    <input type="text" name="custom_field_20070" placeholder="Next Of Kin FirstName" class="form-control" id="inputCustom20070" value="">
                                </div>
                                <div class="col-xs-6">
                                    <input type="text" name="custom_field_20071" placeholder="Next Of Kin LastName" class="form-control" id="inputCustom20071" value="">
                                </div>
                            </div><br>
                            <div class="row">
                                <div class="col-xs-6">
                                    <input type="text" name="custom_field_20072" placeholder="Next Of Kin Phone Number" class="form-control" id="inputCustom20072" value="">
                                </div>
                                <div class="col-xs-6">
                                    <input type="text" name="custom_field_20069" placeholder="Next Of Kin Relationship" class="form-control" id="inputCustom20069" value="">
                                </div>
                            </div><br>
                            <div class="row">
                                <div class="col-xs-6">
                                    <input type="text" name="custom_field_20067" placeholder="BVN" class="form-control" id="inputCustom20067" value="">
                                </div>
                                <div class="col-xs-6">
                                    <input type="text" name="custom_field_20068" placeholder="NIN" class="form-control" id="inputCustom20068" value="">
                                </div>
                            </div><br>
                            <div class="row">
                                <div class="col-xs-6">
                                    <input type="text" name="custom_field_20087" placeholder="Single Line" class="form-control" id="inputCustom20087" value="">
                                </div>
                                <div class="col-xs-6">
                                    <input type="text" name="custom_field_20084" placeholder="Account Officer Email" class="form-control" id="inputCustom20084" value="">
                                </div>
                            </div><br>
                            <div class="row">
                                <div class="col-xs-6">
                                    <input type="text" name="custom_field_20073" placeholder="Next of Kin Email" class="form-control" id="inputCustom20073" value="">
                                </div>
                                <div class="col-xs-6">
                                    <script>
                                        $(function() {
                                            $('.custom-field-date').datepick({

                                                defaultDate: '29/10/2024',
                                                showTrigger: '#calImg',
                                                yearRange: 'c-20:c+20',
                                                showTrigger: '#calImg',

                                                dateFormat: 'dd/mm/yyyy',
                                                minDate: '01/01/1980'
                                            });
                                        });
                                    </script>
                                    <input type="text" name="custom_field_20075" placeholder="Date Of Employment" class="form-control custom-field-date" id="inputCustom20075" value="">
                                </div>
                            </div><br>
                        </div><br>
                    </div>
                </div>
            </form>
        </div><!-- /.box -->
        <div class="row">
            <div class="col-xs-6">
                <div class="pull-left">
                    <div id="export_button">
                    </div>
                </div>
            </div>
            <div class="col-xs-6">
                <div class="pull-right">

                    <div class="btn-group-horizontal">
                        <a type="button" class="btn btn-default" href="/home/filter_table_columns?filter_type=arrears_loans">Show/Hide Columns</a>
                    </div>
                </div>
            </div>
        </div>
        <div class="box box-info">
            <div class="row" style="margin-right:0.2%;margin-left:0.2%;margin-top: 1%;">
                <div class="col-sm-12 table-responsive">
                    <table id="view-loans-arrears" class="table table-condensed table-hover dataTable" style="width: 100%;">
                        <thead>
                            <tr style="background-color: #F9FAFB">
                                <th class="not-export-col">
                                    View
                                </th>
                                <th>
                                    Name
                                </th>
                                <th>
                                    Loan#
                                </th>
                                <th class="text-right">
                                    Principal
                                </th>
                                <th class="text-right">
                                    Due
                                </th>
                                <th class="text-right">
                                    Paid
                                </th>
                                <th class="text-right">
                                    PastDue
                                </th>
                                <th class="text-right">
                                    Amortization
                                </th>
                                <th class="text-right">
                                    PendingDue
                                </th>
                                <th>
                                    Status
                                </th>
                            </tr>
                        </thead>
                        <tfoot class="bg-gray">
                            <tr>
                                <th style="text-align:right"></th>
                                <th style="text-align:right"></th>
                                <th style="text-align:right"></th>
                                <th style="text-align:right"></th>
                                <th style="text-align:right"></th>
                                <th style="text-align:right"></th>
                                <th style="text-align:right"></th>
                                <th style="text-align:right"></th>
                                <th style="text-align:right"></th>
                                <th style="text-align:right"></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
        <script type="text/javascript" language="javascript">
            $(document).ready(function() {

                $.ajaxSetup({
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    }
                });


                var dataTable = $('#view-loans-arrears').DataTable({
                    "dom": '<"pull-left"f>r<"pull-right"l>tip',
                    "order": [0, 'desc'],
                    "fixedHeader": {
                        "header": true
                    },
                    "autoWidth": true,
                    "lengthMenu": [
                        [20, 50, 100, 250, 500, 2500],
                        [20, 50, 100, 250, 500, "2500 (Slow)"]
                    ],
                    "iDisplayLength": 50,
                    "processing": true,
                    "serverSide": true,
                    "language": {
                        "processing": "<img src='/images/ajax-loader.gif'> Processing..",
                        "searchPlaceholder": "Search loans",
                        "emptyTable": "No data found. No loans found.",
                        search: ""
                    },
                    "columnDefs": [{
                            "targets": [0, 6, 7, 8, 9], // column or columns numbers
                            "orderable": false
                        },

                        {
                            className: "text-right",
                            "targets": [3, 4, 5, 6, 7, 8]
                        }
                    ],
                    "ajax": {
                        url: "/loans/process_loans?page_current=arrears_loans", // json datasource
                        type: "post", // method  , by default get
                        data: function(d) {
                            d.search_post = 1;
                            d.overdue_days = $('#overdue_days').val(); // send overdue_days
                        },
                        error: function() { // error handling
                            $(".view-loans-arrears-error").html("");
                            $("#view-loans-arrears").append('<tbody class="borrowers-list-error"><tr><th colspan="3">No data found in the server</th></tr></tbody>');
                            $("#view-loans-arrears-processing").css("display", "none");

                        }
                    },
                    stateSave: false,
                    "footerCallback": function(row, data, start, end, display) {
                        var api = this.api(),
                            data;
                        var sumVal = function(nStr, inD, outD, sep) {
                            nStr += '';
                            var dpos = nStr.indexOf(inD);
                            var nStrEnd = '';
                            if (dpos != -1) {
                                nStrEnd = outD + nStr.substring(dpos + 1, nStr.length);
                                nStr = nStr.substring(0, dpos);
                            }
                            var rgx = /(\d+)(\d{3})/;
                            while (rgx.test(nStr)) {
                                nStr = nStr.replace(rgx, '$1' + sep + '$2');
                            }
                            return nStr + nStrEnd;
                        };
                        // Remove the formatting to get integer data for summation
                        var intVal = function(i) {
                            if (typeof i === 'string') {
                                i = i.replace(/[\$,]|<(\w+)\b[^<>]*>[\s\S]*?<\/\1>|<br\s*[\/]?>/g, '');
                                i = i.replace(/[\$.]|<(\w+)\b[^<>]*>[\s\S]*?<\/\1>|<br\s*[\/]?>/g, '.');
                                i = i * 1;

                                return i;
                            } else if (typeof i === 'number') {

                                return i;
                            } else {
                                return 0;
                            }
                        };
                        // Total over this page
                        pageTotal3 = api
                            .column(3, {
                                page: 'current'
                            })
                            .data()
                            .reduce(function(a, b) {
                                return intVal(a) + intVal(b);
                            }, 0);

                        // Update footer
                        var ss = '' + pageTotal3.toFixed(2).toString() + '';
                        ss = sumVal(ss, ".", ".", ",");
                        $(api.column(3).footer()).html(ss + '');
                        // Total over this page
                        pageTotal4 = api
                            .column(4, {
                                page: 'current'
                            })
                            .data()
                            .reduce(function(a, b) {
                                return intVal(a) + intVal(b);
                            }, 0);

                        // Update footer
                        var ss = '' + pageTotal4.toFixed(2).toString() + '';
                        ss = sumVal(ss, ".", ".", ",");
                        $(api.column(4).footer()).html(ss + '');
                        // Total over this page
                        pageTotal5 = api
                            .column(5, {
                                page: 'current'
                            })
                            .data()
                            .reduce(function(a, b) {
                                return intVal(a) + intVal(b);
                            }, 0);

                        // Update footer
                        var ss = '' + pageTotal5.toFixed(2).toString() + '';
                        ss = sumVal(ss, ".", ".", ",");
                        $(api.column(5).footer()).html(ss + '');
                        // Total over this page
                        pageTotal6 = api
                            .column(6, {
                                page: 'current'
                            })
                            .data()
                            .reduce(function(a, b) {
                                return intVal(a) + intVal(b);
                            }, 0);

                        // Update footer
                        var ss = '' + pageTotal6.toFixed(2).toString() + '';
                        ss = sumVal(ss, ".", ".", ",");
                        $(api.column(6).footer()).html(ss + '');
                        // Total over this page
                        pageTotal7 = api
                            .column(7, {
                                page: 'current'
                            })
                            .data()
                            .reduce(function(a, b) {
                                return intVal(a) + intVal(b);
                            }, 0);

                        // Update footer
                        var ss = '' + pageTotal7.toFixed(2).toString() + '';
                        ss = sumVal(ss, ".", ".", ",");
                        $(api.column(7).footer()).html(ss + '');
                        // Total over this page
                        pageTotal8 = api
                            .column(8, {
                                page: 'current'
                            })
                            .data()
                            .reduce(function(a, b) {
                                return intVal(a) + intVal(b);
                            }, 0);

                        // Update footer
                        var ss = '' + pageTotal8.toFixed(2).toString() + '';
                        ss = sumVal(ss, ".", ".", ",");
                        $(api.column(8).footer()).html(ss + '');
                    }
                });


                $('#filter-form').on('submit', function(e) {
                    e.preventDefault(); // prevent default form submission
                    dataTable.ajax.reload(); // refresh DataTable with new params
                    $('#loader').css('display', 'none');
                    $("#view-loans-past-maturity_processing").css("display", "none");

                });


                var buttons = new $.fn.dataTable.Buttons(dataTable, {
                    buttons: [{
                        extend: 'collection',
                        text: 'Export Data',
                        buttons: [{
                                text: 'Print',
                                extend: 'print',
                                exportOptions: {
                                    columns: ':visible:not(.not-export-col)'
                                },
                                footer: true
                            },
                            {
                                text: 'Copy',
                                extend: 'copyHtml5',
                                exportOptions: {
                                    columns: ':visible:not(.not-export-col)'
                                },
                                footer: true
                            },
                            {
                                text: 'Excel',
                                extend: 'excelHtml5',
                                exportOptions: {
                                    columns: ':visible:not(.not-export-col)'
                                },
                                footer: true
                            },
                            {
                                text: 'CSV',
                                extend: 'csvHtml5',
                                exportOptions: {
                                    columns: ':visible:not(.not-export-col)'
                                },
                                footer: true
                            }
                        ]
                    }]
                }).container().appendTo($('#export_button'));
            });
        </script>

        <script>
            $("#pre_loader").hide();
        </script>

    </section>
</div><!-- /.content-wrapper -->



@endsection

@push('script')
<script src="/plugins/select2/select2.full.min.js"></script>
<script src="/include/js/confirm_dialog1.js"></script>
<!-- <script src="/include/js/analytics_live.js"></script> -->
<!-- REQUIRED JS SCRIPTS -->
<script type="text/javascript">
    $(".numeric").numeric();
    $(".positive").numeric({
        negative: false
    });
    $(".positive-integer").numeric({
        decimal: false,
        negative: false
    });
    $(".negative-integer").numeric({
        decimal: false,
        negative: true
    });
    $(".decimal-2-places").numeric({
        decimalPlaces: 2
    });
    $(".decimal-4-places").numeric({
        decimalPlaces: 4
    });
    $("#remove").click(
        function(e) {
            e.preventDefault();
            $(".numeric,.positive,.positive-integer,.decimal-2-places,.decimal-4-places").removeNumeric();
        }
    );
</script>
<script>
    $(function() {
        //Initialize Select2 Elements
        $(".loan_product_id_select").select2({
            placeholder: "All Loan Products"

                ,
            allowClear: true
        });

    });
</script>
<script>
    $(function() {
        //Initialize Select2 Elements
        $(".collector_access_id_select").select2({
            placeholder: "All Loan Officers"

                ,
            allowClear: true
        });

    });
</script>
<script>
    $(function() {
        //Initialize Select2 Elements
        $(".collateral_status_id_select").select2({
            placeholder: "All Collateral Status"

                ,
            allowClear: true
        });

    });
</script>
<script>
    $(function() {
        //Initialize Select2 Elements
        $(".loan_product_id_select").select2({
            placeholder: "All Loan Products"

                ,
            allowClear: true
        });

    });
</script>
<script>
    $(function() {
        //Initialize Select2 Elements
        $(".collector_access_id_select").select2({
            placeholder: "All Loan Officers"

                ,
            allowClear: true
        });

    });
</script>
<script>
    $(function() {
        //Initialize Select2 Elements
        $(".collateral_status_id_select").select2({
            placeholder: "All Collateral Status"

                ,
            allowClear: true
        });

    });
</script>
<script>
    function get_loan_comments(id) {
        $('input[name=loan_id]').val(id);
        $.get("/loans/loan_comments/get_loan_comments", {
            "id": id
        }, function(data) {
            data = JSON.parse(data);
            if (data !== null) {
                $(".modal-body").html(data.comments);
            }
        });
    }
    $(document).ready(function() {
        $("#myModal").on("show.bs.modal", function(e) {
            $(".modal-body").html('<i>Loading. Please Wait... <i class="fa fa-spinner fa-spin"></i></i>');
            var id = $(e.relatedTarget).data('target-id');
            get_loan_comments(id);
        });
        $("#add_comments_form").submit(function(e) {
            $(".add_comment_modal").hide();
            $(".modal-body").html('<i>Adding Comment. Please Wait... <i class="fa fa-spinner fa-spin"></i></i>');
            var url = "/loans/loan_comments/add_comments_modal";
            var loan_id = $('input[name=loan_id]').val();
            $.ajax({
                type: "POST",
                url: url,
                data: $(this).serialize(), // serializes 
                success: function(data) {
                    get_loan_comments(loan_id);
                    $(".add_comment_modal").show();
                },
                error: function() {
                    $(".add_comment_modal").show();
                }
            });

            e.preventDefault(); // avoid to execute the actual submit of the form.
        });
    });
</script>
<!-- Modal -->
<div class="modal fade" id="myModal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Last 10 Comments</h4>
            </div>

            <div class="modal-body">

            </div>

            <div class="add_comment_modal margin">
                <div class="box box-warning">
                    <div class="box-header with-border">
                        <h3 class="box-title">Add Comment</h3>
                    </div>
                    <form class="form-horizontal" method="post" enctype="multipart/form-data" name="add_comments_form" id="add_comments_form">
                        <input type="hidden" name="add_comments" value="1">
                        <input type="hidden" name="loan_id" value="">
                        <div class="form-group">

                            <label for="inputcommentsStaff" class="col-sm-3 control-label">By</label>
                            <div class="col-sm-9">
                                <div style="margin:7px 0 0 0;">Tommy Henry</div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="inputcommentsDescription" class="col-sm-3 control-label">Comments</label>
                            <div class="col-sm-9">
                                <textarea name="comments_description" class="form-control" id="inputcommentsDescription" rows="4" required></textarea>
                            </div>
                        </div>
                        <div class="box-footer">
                            <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close</button>
                            <button type="submit" class="btn btn-info pull-right">Submit</button>
                        </div><!-- /.box-footer -->
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endpush