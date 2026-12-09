@extends('site.loans.public.layout')
@php
$stepTitle = 'Personal Details';
$fv = fn($k) => old($k, $draft[$k] ?? '');
@endphp

@section('content')
<form method="POST" action="{{ route('public-loan.step.save', 'step-one') }}"
    x-data="pub1Form()"
    x-init="init()"
    @submit.prevent="trySubmit"
    novalidate>
    @csrf

    {{-- Name row --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-5">
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Title</label>
            <select name="title" x-model="f.title" class="inp">
                <option value="">Select</option>
                @foreach(['Mr','Mrs','Miss','Dr','Prof','Alhaji','Alhaja','Chief','Engr'] as $t)
                    <option value="{{ $t }}" @selected($fv('title') === $t)>{{ $t }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">First Name <span class="text-red-500">*</span></label>
            <input name="first_name" x-model="f.first_name"
                @input="f.first_name=f.first_name.replace(/[^a-zA-Z\s\-]/g,'')"
                @blur="touch('first_name')"
                :class="hasErr('first_name') ? 'inp inp-err' : 'inp'"
                placeholder="First name" value="{{ $fv('first_name') }}">
            <p class="err" x-show="hasErr('first_name')" x-text="errs.first_name"></p>
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Last Name <span class="text-red-500">*</span></label>
            <input name="last_name" x-model="f.last_name"
                @input="f.last_name=f.last_name.replace(/[^a-zA-Z\s\-]/g,'')"
                @blur="touch('last_name')"
                :class="hasErr('last_name') ? 'inp inp-err' : 'inp'"
                placeholder="Last name" value="{{ $fv('last_name') }}">
            <p class="err" x-show="hasErr('last_name')" x-text="errs.last_name"></p>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-5">
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Middle Name</label>
            <input name="middle_name" x-model="f.middle_name"
                @input="f.middle_name=f.middle_name.replace(/[^a-zA-Z\s\-]/g,'')"
                class="inp" placeholder="Middle name" value="{{ $fv('middle_name') }}">
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Date of Birth <span class="text-red-500">*</span></label>
            <input type="date" name="date_of_birth" x-model="f.date_of_birth"
                @blur="touch('date_of_birth')"
                :max="maxDob"
                :class="hasErr('date_of_birth') ? 'inp inp-err' : 'inp'"
                value="{{ $fv('date_of_birth') }}">
            <p class="err" x-show="hasErr('date_of_birth')" x-text="errs.date_of_birth"></p>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-5">
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">BVN <span class="text-red-500">*</span></label>
            <input name="bvn" x-model="f.bvn"
                @input="f.bvn=f.bvn.replace(/\D/g,'').slice(0,11)"
                @blur="touch('bvn')"
                :class="hasErr('bvn') ? 'inp inp-err' : 'inp'"
                inputmode="numeric" maxlength="11"
                placeholder="11-digit BVN" value="{{ $fv('bvn') }}">
            <p class="err" x-show="hasErr('bvn')" x-text="errs.bvn"></p>
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">NIN <span class="text-red-500">*</span></label>
            <input name="nin" x-model="f.nin"
                @input="f.nin=f.nin.replace(/\D/g,'').slice(0,11)"
                @blur="touch('nin')"
                :class="hasErr('nin') ? 'inp inp-err' : 'inp'"
                inputmode="numeric" maxlength="11"
                placeholder="11-digit NIN" value="{{ $fv('nin') }}">
            <p class="err" x-show="hasErr('nin')" x-text="errs.nin"></p>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-5">
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Mobile Number <span class="text-red-500">*</span></label>
            <input type="tel" name="mobile_number" x-model="f.mobile_number"
                @input="f.mobile_number=f.mobile_number.replace(/\D/g,'').slice(0,11)"
                @blur="touch('mobile_number')"
                :class="hasErr('mobile_number') ? 'inp inp-err' : 'inp'"
                inputmode="numeric" maxlength="11"
                placeholder="e.g. 08012345678" value="{{ $fv('mobile_number') }}">
            <p class="err" x-show="hasErr('mobile_number')" x-text="errs.mobile_number"></p>
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Email Address <span class="text-red-500">*</span></label>
            <input type="email" name="email" class="inp bg-slate-50 cursor-not-allowed" value="{{ $verifiedEmail }}" readonly>
        </div>
    </div>

    <div class="mb-5">
        <label class="block text-sm font-semibold text-slate-800 mb-1.5">Home Address <span class="text-red-500">*</span></label>
        <input name="home_address" x-model="f.home_address"
            @blur="touch('home_address')"
            :class="hasErr('home_address') ? 'inp inp-err' : 'inp'"
            placeholder="Full residential address" value="{{ $fv('home_address') }}">
        <p class="err" x-show="hasErr('home_address')" x-text="errs.home_address"></p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-8">
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">State <span class="text-red-500">*</span></label>
            <select name="state" x-model="f.state" @change="onStateChange(); touch('state')"
                :class="hasErr('state') ? 'inp inp-err' : 'inp'">
                <option value="">Select state</option>
                <template x-for="s in stateList" :key="s">
                    <option :value="s" :selected="f.state === s" x-text="s"></option>
                </template>
            </select>
            <p class="err" x-show="hasErr('state')" x-text="errs.state"></p>
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">LGA <span class="text-red-500">*</span></label>
            <select name="lga" x-model="f.lga" @change="touch('lga')"
                :class="hasErr('lga') ? 'inp inp-err' : 'inp'">
                <option value="">Select LGA</option>
                <template x-for="l in lgaList" :key="l">
                    <option :value="l" :selected="f.lga === l" x-text="l"></option>
                </template>
            </select>
            <p class="err" x-show="hasErr('lga')" x-text="errs.lga"></p>
        </div>
    </div>

    <div class="flex justify-end">
        <button type="submit"
            :disabled="!canProceed"
            :class="canProceed ? 'bg-rexNavy hover:bg-blue-900 cursor-pointer shadow' : 'bg-slate-300 cursor-not-allowed'"
            class="px-8 py-3 rounded-xl text-sm font-semibold text-white transition">
            Proceed →
        </button>
    </div>
</form>
@endsection

@php
$s1Data = [
    'title'          => old('title',          $draft['title']          ?? ''),
    'first_name'     => old('first_name',     $draft['first_name']     ?? ''),
    'middle_name'    => old('middle_name',    $draft['middle_name']    ?? ''),
    'last_name'      => old('last_name',      $draft['last_name']      ?? ''),
    'bvn'            => old('bvn',            $draft['bvn']            ?? ''),
    'nin'            => old('nin',            $draft['nin']            ?? ''),
    'date_of_birth'  => old('date_of_birth',  $draft['date_of_birth']  ?? ''),
    'mobile_number'  => old('mobile_number',  $draft['mobile_number']  ?? ''),
    'home_address'   => old('home_address',   $draft['home_address']   ?? ''),
    'state'          => old('state',          $draft['state']          ?? ''),
    'lga'            => old('lga',            $draft['lga']            ?? ''),
    'email'          => old('email',          $draft['email']          ?? ''),
];
@endphp
@push('scripts')
<script>
const p1ServerErrors = @json($errors->toArray());
const p1Init = @json($s1Data);

const statesLgas = {
    "Abia":["Aba North","Aba South","Arochukwu","Bende","Ikwuano","Isiala Ngwa North","Isiala Ngwa South","Isuikwuato","Obi Ngwa","Ohafia","Osisioma","Ugwunagbo","Ukwa East","Ukwa West","Umuahia North","Umuahia South","Umu Nneochi"],
    "Adamawa":["Demsa","Fufure","Ganye","Gayuk","Gombi","Grie","Hong","Jada","Larmurde","Madagali","Maiha","Mayo Belwa","Michika","Mubi North","Mubi South","Numan","Shelleng","Song","Toungo","Yola North","Yola South"],
    "Akwa Ibom":["Abak","Eastern Obolo","Eket","Esit Eket","Essien Udim","Etim Ekpo","Etinan","Ibeno","Ibesikpo Asutan","Ibiono-Ibom","Ika","Ikono","Ikot Abasi","Ikot Ekpene","Ini","Itu","Mbo","Mkpat-Enin","Nsit-Atai","Nsit-Ibom","Nsit-Ubium","Obot Akara","Okobo","Onna","Oron","Oruk Anam","Udung-Uko","Ukanafun","Uruan","Urue-Offong/Oruko","Uyo"],
    "Anambra":["Aguata","Anambra East","Anambra West","Anaocha","Awka North","Awka South","Ayamelum","Dunukofia","Ekwusigo","Idemili North","Idemili South","Ihiala","Njikoka","Nnewi North","Nnewi South","Ogbaru","Onitsha North","Onitsha South","Orumba North","Orumba South","Oyi"],
    "Bauchi":["Alkaleri","Bauchi","Bogoro","Damban","Darazo","Dass","Gamawa","Ganjuwa","Giade","Itas/Gadau","Jama'are","Katagum","Kirfi","Misau","Ningi","Shira","Tafawa Balewa","Toro","Warji","Zaki"],
    "Bayelsa":["Brass","Ekeremor","Kolokuma/Opokuma","Nembe","Ogbia","Sagbama","Southern Ijaw","Yenagoa"],
    "Benue":["Ado","Agatu","Apa","Buruku","Gboko","Guma","Gwer East","Gwer West","Katsina-Ala","Konshisha","Kwande","Logo","Makurdi","Obi","Ogbadibo","Ohimini","Oju","Okpokwu","Otukpo","Tarka","Ukum","Ushongo","Vandeikya"],
    "Borno":["Abadam","Askira/Uba","Bama","Bayo","Biu","Chibok","Damboa","Dikwa","Gubio","Guzamala","Gwoza","Hawul","Jere","Kaga","Kala/Balge","Konduga","Kukawa","Kwaya Kusar","Mafa","Magumeri","Maiduguri","Marte","Mobbar","Monguno","Ngala","Nganzai","Shani"],
    "Cross River":["Abi","Akamkpa","Akpabuyo","Bakassi","Bekwarra","Biase","Boki","Calabar Municipal","Calabar South","Etung","Ikom","Obanliku","Obubra","Obudu","Odukpani","Ogoja","Yakuur","Yala"],
    "Delta":["Aniocha North","Aniocha South","Bomadi","Burutu","Ethiope East","Ethiope West","Ika North East","Ika South","Isoko North","Isoko South","Ndokwa East","Ndokwa West","Okpe","Oshimili North","Oshimili South","Patani","Sapele","Udu","Ughelli North","Ughelli South","Ukwuani","Uvwie","Warri North","Warri South","Warri South West"],
    "Ebonyi":["Abakaliki","Afikpo North","Afikpo South","Ebonyi","Ezza North","Ezza South","Ikwo","Ishielu","Ivo","Izzi","Ohaozara","Ohaukwu","Onicha"],
    "Edo":["Akoko-Edo","Egor","Esan Central","Esan North-East","Esan South-East","Esan West","Etsako Central","Etsako East","Etsako West","Igueben","Ikpoba-Okha","Orhionmwon","Oredo","Ovia North-East","Ovia South-West","Owan East","Owan West","Uhunmwonde"],
    "Ekiti":["Ado Ekiti","Efon","Ekiti East","Ekiti South-West","Ekiti West","Emure","Gbonyin","Ido/Osi","Ijero","Ikere","Ikole","Ilejemeje","Irepodun/Ifelodun","Ise/Orun","Moba","Oye"],
    "Enugu":["Aninri","Awgu","Enugu East","Enugu North","Enugu South","Ezeagu","Igbo Etiti","Igbo Eze North","Igbo Eze South","Isi Uzo","Nkanu East","Nkanu West","Nsukka","Oji River","Udenu","Udi","Uzo Uwani"],
    "FCT":["Abaji","Bwari","Gwagwalada","Kuje","Kwali","Municipal Area Council"],
    "Gombe":["Akko","Balanga","Billiri","Dukku","Funakaye","Gombe","Kaltungo","Kwami","Nafada","Shongom","Yamaltu/Deba"],
    "Imo":["Aboh Mbaise","Ahiazu Mbaise","Ehime Mbano","Ezinihitte","Ideato North","Ideato South","Ihitte/Uboma","Ikeduru","Isiala Mbano","Isu","Mbaitoli","Ngor Okpala","Njaba","Nkwerre","Nwangele","Obowo","Oguta","Ohaji/Egbema","Okigwe","Orlu","Orsu","Oru East","Oru West","Owerri Municipal","Owerri North","Owerri West","Unuimo"],
    "Jigawa":["Auyo","Babura","Biriniwa","Birnin Kudu","Buji","Dutse","Gagarawa","Garki","Gumel","Guri","Gwaram","Gwiwa","Hadejia","Jahun","Kafin Hausa","Kaugama","Kazaure","Kiri Kasama","Kiyawa","Maigatari","Malam Madori","Miga","Ringim","Roni","Sule Tankarkar","Taura","Yankwashi"],
    "Kaduna":["Birnin Gwari","Chikun","Giwa","Igabi","Ikara","Jaba","Jema'a","Kachia","Kaduna North","Kaduna South","Kagarko","Kajuru","Kaura","Kauru","Kubau","Kudan","Lere","Makarfi","Sabon Gari","Sanga","Soba","Zangon Kataf","Zaria"],
    "Kano":["Ajingi","Albasu","Bagwai","Bebeji","Bichi","Bunkure","Dala","Dambatta","Dawakin Kudu","Dawakin Tofa","Doguwa","Fagge","Gabasawa","Garko","Garun Mallam","Gaya","Gezawa","Gwale","Gwarzo","Kabo","Kano Municipal","Karaye","Kibiya","Kiru","Kumbotso","Kunchi","Kura","Madobi","Makoda","Minjibir","Nasarawa","Rano","Rimin Gado","Rogo","Shanono","Sumaila","Takai","Tarauni","Tofa","Tsanyawa","Tudun Wada","Ungogo","Warawa","Wudil"],
    "Katsina":["Bakori","Batagarawa","Batsari","Baure","Bindawa","Charanchi","Dan Musa","Dandume","Danja","Daura","Dutsi","Dutsin Ma","Faskari","Funtua","Ingawa","Jibia","Kafur","Kaita","Kankara","Kankia","Katsina","Kurfi","Kusada","Mai'Adua","Malumfashi","Mani","Mashi","Matazu","Musawa","Rimi","Sabuwa","Safana","Sandamu","Zango"],
    "Kebbi":["Aleiro","Arewa Dandi","Argungu","Augie","Bagudo","Birnin Kebbi","Bunza","Dandi","Fakai","Gwandu","Jega","Kalgo","Koko/Besse","Maiyama","Ngaski","Sakaba","Shanga","Suru","Wasagu/Danko","Yauri","Zuru"],
    "Kogi":["Adavi","Ajaokuta","Ankpa","Bassa","Dekina","Ibaji","Idah","Igalamela-Odolu","Ijumu","Kabba/Bunu","Kogi","Lokoja","Mopa-Muro","Ofu","Ogori/Magongo","Okehi","Okene","Olamaboro","Omala","Yagba East","Yagba West"],
    "Kwara":["Asa","Baruten","Edu","Ekiti","Ifelodun","Ilorin East","Ilorin South","Ilorin West","Irepodun","Isin","Kaiama","Moro","Offa","Oke Ero","Oyun","Pategi"],
    "Lagos":["Agege","Ajeromi-Ifelodun","Alimosho","Amuwo-Odofin","Apapa","Badagry","Epe","Eti-Osa","Ibeju-Lekki","Ifako-Ijaiye","Ikeja","Ikorodu","Kosofe","Lagos Island","Lagos Mainland","Mushin","Ojo","Oshodi-Isolo","Shomolu","Surulere"],
    "Nasarawa":["Akwanga","Awe","Doma","Karu","Keana","Keffi","Kokona","Lafia","Nasarawa","Nasarawa Egon","Obi","Toto","Wamba"],
    "Niger":["Agaie","Agwara","Bida","Borgu","Bosso","Chanchaga","Edati","Gbako","Gurara","Katcha","Kontagora","Lapai","Lavun","Magama","Mariga","Mashegu","Mokwa","Moya","Paikoro","Rafi","Rijau","Shiroro","Suleja","Tafa","Wushishi"],
    "Ogun":["Abeokuta North","Abeokuta South","Ado-Odo/Ota","Egbado North","Egbado South","Ewekoro","Ifo","Ijebu East","Ijebu North","Ijebu North East","Ijebu Ode","Ikenne","Imeko Afon","Ipokia","Obafemi Owode","Odeda","Odogbolu","Ogun Waterside","Remo North","Shagamu"],
    "Ondo":["Akoko North-East","Akoko North-West","Akoko South-East","Akoko South-West","Akure North","Akure South","Ese Odo","Idanre","Ifedore","Ilaje","Ile Oluji/Okeigbo","Irele","Odigbo","Okitipupa","Ondo East","Ondo West","Ose","Owo"],
    "Osun":["Aiyedade","Aiyedire","Atakumosa East","Atakumosa West","Boluwaduro","Boripe","Ede North","Ede South","Egbedore","Ejigbo","Ife Central","Ife East","Ife North","Ife South","Ifedayo","Ifelodun","Ila","Ilesa East","Ilesa West","Irepodun","Irewole","Isokan","Iwo","Obokun","Odo Otin","Ola Oluwa","Olorunda","Oriade","Orolu","Osogbo"],
    "Oyo":["Afijio","Akinyele","Atiba","Atisbo","Egbeda","Ibadan North","Ibadan North-East","Ibadan North-West","Ibadan South-East","Ibadan South-West","Ibarapa Central","Ibarapa East","Ibarapa North","Ido","Irepo","Iseyin","Itesiwaju","Iwajowa","Kajola","Lagelu","Ogbomosho North","Ogbomosho South","Ogo Oluwa","Olorunsogo","Oluyole","Ona Ara","Orelope","Ori Ire","Oyo East","Oyo West","Saki East","Saki West","Surulere"],
    "Plateau":["Barkin Ladi","Bassa","Bokkos","Jos East","Jos North","Jos South","Kanam","Kanke","Langtang North","Langtang South","Mangu","Mikang","Pankshin","Qua'an Pan","Riyom","Shendam","Wase"],
    "Rivers":["Abua/Odual","Ahoada East","Ahoada West","Akuku-Toru","Andoni","Asari-Toru","Bonny","Degema","Eleme","Emohua","Etche","Gokana","Ikwerre","Khana","Obio/Akpor","Ogba/Egbema/Ndoni","Ogu/Bolo","Okrika","Omuma","Opobo/Nkoro","Oyigbo","Port Harcourt","Tai"],
    "Sokoto":["Binji","Bodinga","Dange Shuni","Gada","Goronyo","Gudu","Gwadabawa","Illela","Isa","Kware","Kebbe","Rabah","Sabon Birni","Shagari","Silame","Sokoto North","Sokoto South","Tambuwal","Tangaza","Tureta","Wamako","Wurno","Yabo"],
    "Taraba":["Ardo Kola","Bali","Donga","Gashaka","Gassol","Ibi","Jalingo","Karim Lamido","Kumi","Lau","Sardauna","Takum","Ussa","Wukari","Yorro","Zing"],
    "Yobe":["Bade","Bursari","Damaturu","Fika","Fune","Geidam","Gujba","Gulani","Jakusko","Karasuwa","Machina","Nangere","Nguru","Potiskum","Tarmuwa","Yunusari","Yusufari"],
    "Zamfara":["Anka","Bakura","Birnin Magaji/Kiyaw","Bukkuyum","Bungudu","Gummi","Gusau","Kaura Namoda","Maradun","Maru","Shinkafi","Talata Mafara","Tsafe","Zurmi"]
};

function pub1Form() {
    return {
        f: { ...p1Init },
        stateList: Object.keys(statesLgas),
        lgaList: [],
        touched: {},
        errs: {},

        get maxDob() {
            const d = new Date();
            d.setFullYear(d.getFullYear() - 18);
            return d.toISOString().split('T')[0];
        },

        init() {
            if (this.f.state) this.lgaList = statesLgas[this.f.state] || [];
            Object.entries(p1ServerErrors).forEach(([k, msgs]) => {
                this.errs[k] = msgs[0];
                this.touched[k] = true;
            });
        },

        onStateChange() {
            this.lgaList = statesLgas[this.f.state] || [];
            this.f.lga = '';
        },

        touch(field) {
            this.touched[field] = true;
            this.validateField(field);
        },

        hasErr(field) {
            return this.touched[field] && !!this.errs[field];
        },

        validateField(field) {
            const v = (this.f[field] ?? '').toString().trim();
            const nameRe = /^[a-zA-Z\s\-]+$/;
            let msg = '';
            if (field === 'first_name') {
                if (!v) msg = 'First name is required.';
                else if (!nameRe.test(v)) msg = 'Letters, spaces and hyphens only.';
            } else if (field === 'last_name') {
                if (!v) msg = 'Last name is required.';
                else if (!nameRe.test(v)) msg = 'Letters, spaces and hyphens only.';
            } else if (field === 'bvn') {
                if (!v) msg = 'BVN is required.';
                else if (!/^\d{11}$/.test(v)) msg = 'BVN must be exactly 11 digits.';
            } else if (field === 'nin') {
                if (!v) msg = 'NIN is required.';
                else if (!/^\d{11}$/.test(v)) msg = 'NIN must be exactly 11 digits.';
            } else if (field === 'date_of_birth') {
                if (!v) msg = 'Date of birth is required.';
                else {
                    const dob = new Date(v);
                    const cutoff = new Date();
                    cutoff.setFullYear(cutoff.getFullYear() - 18);
                    if (dob > cutoff) msg = 'You must be at least 18 years old.';
                }
            } else if (field === 'mobile_number') {
                if (!v) msg = 'Mobile number is required.';
                else if (!/^\d{11}$/.test(v)) msg = 'Mobile number must be exactly 11 digits.';
            } else if (field === 'home_address') {
                if (!v) msg = 'Home address is required.';
            } else if (field === 'state') {
                if (!v) msg = 'Please select your state.';
            } else if (field === 'lga') {
                if (!v) msg = 'Please select your LGA.';
            } else if (field === 'email') {
                if (!v) msg = 'Email address is required.';
                else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) msg = 'Please enter a valid email address.';
            }
            if (msg) this.errs[field] = msg;
            else delete this.errs[field];
        },

        get canProceed() {
            const f = this.f;
            const nameRe = /^[a-zA-Z\s\-]+$/;
            return !!(
                (f.first_name||'').trim() && nameRe.test((f.first_name||'').trim()) &&
                (f.last_name||'').trim() && nameRe.test((f.last_name||'').trim()) &&
                /^\d{11}$/.test(f.bvn||'') &&
                /^\d{11}$/.test(f.nin||'') &&
                f.date_of_birth && (() => { const d=new Date(f.date_of_birth),c=new Date(); c.setFullYear(c.getFullYear()-18); return d<=c; })() &&
                /^\d{11}$/.test(f.mobile_number||'') &&
                (f.home_address||'').trim() &&
                f.state && f.lga &&
                /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test((f.email||'').trim())
            );
        },

        trySubmit() {
            ['first_name','last_name','bvn','nin','date_of_birth','mobile_number','home_address','state','lga','email'].forEach(k => {
                this.touched[k] = true;
                this.validateField(k);
            });
            if (!this.canProceed) return;
            this.$el.submit();
        },
    };
}
</script>
@endpush
