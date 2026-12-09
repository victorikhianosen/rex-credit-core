@extends('site.loans.personal.layout')
@php
$stepTitle = 'Personal Details';

$statesLgas = [
    'Abia'        => ['Aba North','Aba South','Arochukwu','Bende','Ikwuano','Isiala Ngwa North','Isiala Ngwa South','Isuikwuato','Obi Ngwa','Ohafia','Osisioma','Ugwunagbo','Ukwa East','Ukwa West','Umuahia North','Umuahia South','Umu Nneochi'],
    'Adamawa'     => ['Demsa','Fufure','Ganye','Gayuk','Gombi','Grie','Hong','Jada','Lamurde','Madagali','Maiha','Mayo Belwa','Michika','Mubi North','Mubi South','Numan','Shelleng','Song','Toungo','Yola North','Yola South'],
    'Akwa Ibom'   => ['Abak','Eastern Obolo','Eket','Esit Eket','Essien Udim','Etim Ekpo','Etinan','Ibeno','Ibesikpo Asutan','Ibiono-Ibom','Ika','Ikono','Ikot Abasi','Ikot Ekpene','Ini','Itu','Mbo','Mkpat-Enin','Nsit-Atai','Nsit-Ibom','Nsit-Ubium','Obot Akara','Okobo','Onna','Oron','Oruk Anam','Udung-Uko','Ukanafun','Uruan','Urue-Offong/Oruko','Uyo'],
    'Anambra'     => ['Aguata','Anambra East','Anambra West','Anaocha','Awka North','Awka South','Ayamelum','Dunukofia','Ekwusigo','Idemili North','Idemili South','Ihiala','Njikoka','Nnewi North','Nnewi South','Ogbaru','Onitsha North','Onitsha South','Orumba North','Orumba South','Oyi'],
    'Bauchi'      => ['Alkaleri','Bauchi','Bogoro','Damban','Darazo','Dass','Gamawa','Ganjuwa','Giade','Itas/Gadau','Jama\'are','Katagum','Kirfi','Misau','Ningi','Shira','Tafawa Balewa','Toro','Warji','Zaki'],
    'Bayelsa'     => ['Brass','Ekeremor','Kolokuma/Opokuma','Nembe','Ogbia','Sagbama','Southern Ijaw','Yenagoa'],
    'Benue'       => ['Ado','Agatu','Apa','Buruku','Gboko','Guma','Gwer East','Gwer West','Katsina-Ala','Konshisha','Kwande','Logo','Makurdi','Obi','Ogbadibo','Ohimini','Oju','Okpokwu','Otukpo','Tarka','Ukum','Ushongo','Vandeikya'],
    'Borno'       => ['Abadam','Askira/Uba','Bama','Bayo','Biu','Chibok','Damboa','Dikwa','Gubio','Guzamala','Gwoza','Hawul','Jere','Kaga','Kala/Balge','Konduga','Kukawa','Kwaya Kusar','Mafa','Magumeri','Maiduguri','Marte','Mobbar','Monguno','Ngala','Nganzai','Shani'],
    'Cross River' => ['Abi','Akamkpa','Akpabuyo','Bakassi','Bekwarra','Biase','Boki','Calabar Municipal','Calabar South','Etung','Ikom','Obanliku','Obubra','Obudu','Odukpani','Ogoja','Yakurr','Yala'],
    'Delta'       => ['Aniocha North','Aniocha South','Bomadi','Burutu','Ethiope East','Ethiope West','Ika North East','Ika South','Isoko North','Isoko South','Ndokwa East','Ndokwa West','Okpe','Oshimili North','Oshimili South','Patani','Sapele','Udu','Ughelli North','Ughelli South','Ukwuani','Uvwie','Warri North','Warri South','Warri South West'],
    'Ebonyi'      => ['Abakaliki','Afikpo North','Afikpo South','Ebonyi','Ezza North','Ezza South','Ikwo','Ishielu','Ivo','Izzi','Ohaozara','Ohaukwu','Onicha'],
    'Edo'         => ['Akoko-Edo','Egor','Esan Central','Esan North-East','Esan South-East','Esan West','Etsako Central','Etsako East','Etsako West','Igueben','Ikpoba Okha','Orhionmwon','Oredo','Ovia North-East','Ovia South-West','Owan East','Owan West','Uhunmwonde'],
    'Ekiti'       => ['Ado Ekiti','Efon','Ekiti East','Ekiti South-West','Ekiti West','Emure','Gbonyin','Ido/Osi','Ijero','Ikere','Ikole','Ilejemeje','Irepodun/Ifelodun','Ise/Orun','Moba','Oye'],
    'Enugu'       => ['Aninri','Awgu','Enugu East','Enugu North','Enugu South','Ezeagu','Igbo Etiti','Igbo Eze North','Igbo Eze South','Isi Uzo','Nkanu East','Nkanu West','Nsukka','Oji River','Udenu','Udi','Uzo Uwani'],
    'FCT'         => ['Abaji','Bwari','Gwagwalada','Kuje','Kwali','Municipal Area Council'],
    'Gombe'       => ['Akko','Balanga','Billiri','Dukku','Funakaye','Gombe','Kaltungo','Kwami','Nafada','Shongom','Yamaltu/Deba'],
    'Imo'         => ['Aboh Mbaise','Ahiazu Mbaise','Ehime Mbano','Ezinihitte','Ideato North','Ideato South','Ihitte/Uboma','Ikeduru','Isiala Mbano','Isu','Mbaitoli','Ngor Okpala','Njaba','Nkwerre','Nwangele','Obowo','Oguta','Ohaji/Egbema','Okigwe','Orlu','Orsu','Oru East','Oru West','Owerri Municipal','Owerri North','Owerri West','Unuimo'],
    'Jigawa'      => ['Auyo','Babura','Biriniwa','Birnin Kudu','Buji','Dutse','Gagarawa','Garki','Gumel','Guri','Gwaram','Gwiwa','Hadejia','Jahun','Kafin Hausa','Kaugama','Kazaure','Kiri Kasama','Kiyawa','Maigatari','Malam Madori','Miga','Ringim','Roni','Sule Tankarkar','Taura','Yankwashi'],
    'Kaduna'      => ['Birnin Gwari','Chikun','Giwa','Igabi','Ikara','Jaba','Jema\'a','Kachia','Kaduna North','Kaduna South','Kagarko','Kajuru','Kaura','Kauru','Kubau','Kudan','Lere','Makarfi','Sabon Gari','Sanga','Soba','Zangon Kataf','Zaria'],
    'Kano'        => ['Ajingi','Albasu','Bagwai','Bebeji','Bichi','Bunkure','Dala','Dambatta','Dawakin Kudu','Dawakin Tofa','Doguwa','Fagge','Gabasawa','Garko','Garun Mallam','Gaya','Gezawa','Gwale','Gwarzo','Kabo','Kano Municipal','Karaye','Kibiya','Kiru','Kumbotso','Kunchi','Kura','Madobi','Makoda','Minjibir','Nasarawa','Rano','Rimin Gado','Rogo','Shanono','Sumaila','Takai','Tarauni','Tofa','Tsanyawa','Tudun Wada','Ungogo','Warawa','Wudil'],
    'Katsina'     => ['Bakori','Batagarawa','Batsari','Baure','Bindawa','Charanchi','Dandume','Danja','Dan Musa','Daura','Dutsi','Dutsin Ma','Faskari','Funtua','Ingawa','Jibia','Kafur','Kaita','Kankara','Kankia','Katsina','Kurfi','Kusada','Mai Adua','Malumfashi','Mani','Mashi','Matazu','Musawa','Rimi','Sabuwa','Safana','Sandamu','Zango'],
    'Kebbi'       => ['Aleiro','Arewa Dandi','Argungu','Augie','Bagudo','Birnin Kebbi','Bunza','Dandi','Fakai','Gwandu','Jega','Kalgo','Koko/Besse','Maiyama','Ngaski','Sakaba','Shanga','Suru','Wasagu/Danko','Yauri','Zuru'],
    'Kogi'        => ['Adavi','Ajaokuta','Ankpa','Bassa','Dekina','Ibaji','Idah','Igalamela Odolu','Ijumu','Kabba/Bunu','Kogi','Lokoja','Mopa Muro','Ofu','Ogori/Magongo','Okehi','Okene','Olamaboro','Omala','Yagba East','Yagba West'],
    'Kwara'       => ['Asa','Baruten','Edu','Ekiti','Ifelodun','Ilorin East','Ilorin South','Ilorin West','Irepodun','Isin','Kaiama','Moro','Offa','Oke Ero','Oyun','Pategi'],
    'Lagos'       => ['Agege','Ajeromi-Ifelodun','Alimosho','Amuwo-Odofin','Apapa','Badagry','Epe','Eti Osa','Ibeju-Lekki','Ifako-Ijaiye','Ikeja','Ikorodu','Kosofe','Lagos Island','Lagos Mainland','Mushin','Ojo','Oshodi-Isolo','Shomolu','Surulere'],
    'Nasarawa'    => ['Akwanga','Awe','Doma','Karu','Keana','Keffi','Kokona','Lafia','Nassarawa','Nassarawa Egon','Obi','Toto','Wamba'],
    'Niger'       => ['Agaie','Agwara','Bida','Borgu','Bosso','Chanchaga','Edati','Gbako','Gurara','Katcha','Kontagora','Lapai','Lavun','Magama','Mariga','Mashegu','Mokwa','Moya','Paikoro','Rafi','Rijau','Shiroro','Suleja','Tafa','Wushishi'],
    'Ogun'        => ['Abeokuta North','Abeokuta South','Ado-Odo/Ota','Egbado North','Egbado South','Ewekoro','Ifo','Ijebu East','Ijebu North','Ijebu North East','Ijebu Ode','Ikenne','Imeko Afon','Ipokia','Obafemi Owode','Odeda','Odogbolu','Ogun Waterside','Remo North','Shagamu'],
    'Ondo'        => ['Akoko North-East','Akoko North-West','Akoko South-East','Akoko South-West','Akure North','Akure South','Ese Odo','Idanre','Ifedore','Ilaje','Ile Oluji/Okeigbo','Irele','Odigbo','Okitipupa','Ondo East','Ondo West','Ose','Owo'],
    'Osun'        => ['Aiyedade','Aiyedire','Atakumosa East','Atakumosa West','Boluwaduro','Boripe','Ede North','Ede South','Egbedore','Ejigbo','Ife Central','Ife East','Ife North','Ife South','Ifedayo','Ifelodun','Ila','Ilesa East','Ilesa West','Irepodun','Irewole','Isokan','Iwo','Obokun','Odo Otin','Ola Oluwa','Olorunda','Oriade','Orolu','Osogbo'],
    'Oyo'         => ['Afijio','Akinyele','Atiba','Atisbo','Egbeda','Ibadan North','Ibadan North-East','Ibadan North-West','Ibadan South-East','Ibadan South-West','Ibarapa Central','Ibarapa East','Ibarapa North','Ido','Irepo','Iseyin','Itesiwaju','Iwajowa','Kajola','Lagelu','Ogbomosho North','Ogbomosho South','Ogo Oluwa','Olorunsogo','Oluyole','Ona Ara','Orelope','Orire','Oyo East','Oyo West','Saki East','Saki West','Surulere'],
    'Plateau'     => ['Barkin Ladi','Bassa','Bokkos','Jos East','Jos North','Jos South','Kanam','Kanke','Langtang North','Langtang South','Mangu','Mikang','Pankshin','Qua\'an Pan','Riyom','Shendam','Wase'],
    'Rivers'      => ['Abua/Odual','Ahoada East','Ahoada West','Akuku-Toru','Andoni','Asari-Toru','Bonny','Degema','Eleme','Emohua','Etche','Gokana','Ikwerre','Khana','Obio/Akpor','Ogba/Egbema/Ndoni','Ogu/Bolo','Okrika','Omuma','Opobo/Nkoro','Oyigbo','Port Harcourt','Tai'],
    'Sokoto'      => ['Binji','Bodinga','Dange Shuni','Gada','Goronyo','Gudu','Gwadabawa','Illela','Isa','Kebbe','Kware','Rabah','Sabon Birni','Shagari','Silame','Sokoto North','Sokoto South','Tambuwal','Tangaza','Tureta','Wamako','Wurno','Yabo'],
    'Taraba'      => ['Ardo Kola','Bali','Donga','Gashaka','Gassol','Ibi','Jalingo','Karim Lamido','Kumi','Lau','Sardauna','Takum','Ussa','Wukari','Yorro','Zing'],
    'Yobe'        => ['Bade','Bursari','Damaturu','Fika','Fune','Geidam','Gujba','Gulani','Jakusko','Karasuwa','Machina','Nangere','Nguru','Potiskum','Tarmuwa','Yunusari','Yusufari'],
    'Zamfara'     => ['Anka','Bakura','Birnin Magaji/Kiyaw','Bukkuyum','Bungudu','Gummi','Gusau','Kaura Namoda','Maradun','Maru','Shinkafi','Talata Mafara','Chafe','Zurmi'],
];

// Pre-fill from old() falling back to session draft
$f = fn($k) => old($k, $draft[$k] ?? '');
$maxDob = \Carbon\Carbon::now()->subYears(18)->format('Y-m-d');
@endphp

@section('content')
<form
    method="POST"
    action="{{ route('personal-loan.step.save', 'step-one') }}"
    x-data="step1Form()"
    x-init="init()"
    @submit.prevent="trySubmit"
    novalidate
>
    @csrf

    {{-- Title + Names --}}
    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 mb-5">
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Title</label>
            <select name="title" x-model="f.title" class="inp">
                <option value="">Select</option>
                @foreach(['Mr','Mrs','Miss','Dr','Prof','Engr'] as $t)
                    <option value="{{ $t }}" @selected($f('title') === $t)>{{ $t }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">First Name <span class="text-red-500">*</span></label>
            <input name="first_name" x-model="f.first_name" @blur="touch('first_name')"
                :class="hasErr('first_name') ? 'inp inp-err' : 'inp'"
                placeholder="First name" value="{{ $f('first_name') }}">
            <p class="err" x-show="hasErr('first_name')" x-text="errs.first_name"></p>
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Middle Name</label>
            <input name="middle_name" x-model="f.middle_name" @blur="touch('middle_name')"
                :class="hasErr('middle_name') ? 'inp inp-err' : 'inp'"
                placeholder="Middle name" value="{{ $f('middle_name') }}">
            <p class="err" x-show="hasErr('middle_name')" x-text="errs.middle_name"></p>
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Last Name <span class="text-red-500">*</span></label>
            <input name="last_name" x-model="f.last_name" @blur="touch('last_name')"
                :class="hasErr('last_name') ? 'inp inp-err' : 'inp'"
                placeholder="Last name" value="{{ $f('last_name') }}">
            <p class="err" x-show="hasErr('last_name')" x-text="errs.last_name"></p>
        </div>
    </div>

    {{-- BVN / NIN / DOB --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-5">
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">BVN <span class="text-red-500">*</span></label>
            <input name="bvn" x-model="f.bvn" @input="f.bvn=f.bvn.replace(/\D/g,'')" @blur="touch('bvn')"
                :class="hasErr('bvn') ? 'inp inp-err' : 'inp'"
                inputmode="numeric" maxlength="11" placeholder="11-digit BVN" value="{{ $f('bvn') }}">
            <p class="err" x-show="hasErr('bvn')" x-text="errs.bvn"></p>
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">NIN <span class="text-red-500">*</span></label>
            <input name="nin" x-model="f.nin" @input="f.nin=f.nin.replace(/\D/g,'')" @blur="touch('nin')"
                :class="hasErr('nin') ? 'inp inp-err' : 'inp'"
                inputmode="numeric" maxlength="11" placeholder="11-digit NIN" value="{{ $f('nin') }}">
            <p class="err" x-show="hasErr('nin')" x-text="errs.nin"></p>
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Date of Birth <span class="text-red-500">*</span></label>
            <input type="date" name="date_of_birth" x-model="f.date_of_birth" @blur="touch('date_of_birth')"
                :class="hasErr('date_of_birth') ? 'inp inp-err' : 'inp'"
                max="{{ $maxDob }}" value="{{ $f('date_of_birth') }}">
            <p class="err" x-show="hasErr('date_of_birth')" x-text="errs.date_of_birth"></p>
        </div>
    </div>

    {{-- Gender / Mobile / Other Number --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-5">
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Gender <span class="text-red-500">*</span></label>
            <select name="gender" x-model="f.gender" @change="touch('gender')"
                :class="hasErr('gender') ? 'inp inp-err' : 'inp'">
                <option value="">Select</option>
                @foreach(['Male','Female'] as $g)
                    <option value="{{ $g }}" @selected($f('gender') === $g)>{{ $g }}</option>
                @endforeach
            </select>
            <p class="err" x-show="hasErr('gender')" x-text="errs.gender"></p>
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Mobile Number <span class="text-red-500">*</span></label>
            <input type="tel" name="mobile" x-model="f.mobile" @input="f.mobile=f.mobile.replace(/\D/g,'')" @blur="touch('mobile')"
                :class="hasErr('mobile') ? 'inp inp-err' : 'inp'"
                inputmode="numeric" maxlength="11" placeholder="e.g. 08012345678" value="{{ $f('mobile') }}">
            <p class="err" x-show="hasErr('mobile')" x-text="errs.mobile"></p>
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Other Number</label>
            <input type="tel" name="other_number" x-model="f.other_number" @input="f.other_number=f.other_number.replace(/\D/g,'')" @blur="touch('other_number')"
                :class="hasErr('other_number') ? 'inp inp-err' : 'inp'"
                inputmode="numeric" maxlength="11" placeholder="Alternative (11 digits)" value="{{ $f('other_number') }}">
            <p class="err" x-show="hasErr('other_number')" x-text="errs.other_number"></p>
        </div>
    </div>

    {{-- Social Media / Email --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-5">
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Social Media Handle</label>
            <input name="social_media" x-model="f.social_media" class="inp" placeholder="e.g. @yourhandle" value="{{ $f('social_media') }}">
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Email Address <span class="text-red-500">*</span></label>
            <input type="email" name="email" class="inp bg-slate-50 cursor-not-allowed" value="{{ $verifiedEmail }}" readonly>
            <p class="text-xs text-slate-400 mt-1">Verified email — cannot be changed here.</p>
        </div>
    </div>

    {{-- Home Address --}}
    <div class="mb-5">
        <label class="block text-sm font-semibold text-slate-800 mb-1.5">Home Address <span class="text-red-500">*</span></label>
        <input name="home_address" x-model="f.home_address" @blur="touch('home_address')"
            :class="hasErr('home_address') ? 'inp inp-err' : 'inp'"
            placeholder="Street address" value="{{ $f('home_address') }}">
        <p class="err" x-show="hasErr('home_address')" x-text="errs.home_address"></p>
    </div>

    {{-- State / LGA / City --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-5">
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">State <span class="text-red-500">*</span></label>
            <select name="state" x-model="f.state" @change="onStateChange(); touch('state')"
                :class="hasErr('state') ? 'inp inp-err' : 'inp'">
                <option value="">Select state</option>
                @foreach(array_keys($statesLgas) as $state)
                    <option value="{{ $state }}" @selected($f('state') === $state)>{{ $state }}</option>
                @endforeach
            </select>
            <p class="err" x-show="hasErr('state')" x-text="errs.state"></p>
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">LGA <span class="text-red-500">*</span></label>
            <select name="lga" x-model="f.lga" @change="touch('lga')"
                :class="hasErr('lga') ? 'inp inp-err' : 'inp'"
                :disabled="!lgas.length">
                <option value="">Select LGA</option>
                <template x-for="lga in lgas" :key="lga">
                    <option :value="lga" :selected="lga === f.lga" x-text="lga"></option>
                </template>
            </select>
            <p class="err" x-show="hasErr('lga')" x-text="errs.lga"></p>
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">City <span class="text-red-500">*</span></label>
            <input name="city" x-model="f.city" @blur="touch('city')"
                :class="hasErr('city') ? 'inp inp-err' : 'inp'"
                placeholder="e.g. Ikeja" value="{{ $f('city') }}">
            <p class="err" x-show="hasErr('city')" x-text="errs.city"></p>
        </div>
    </div>

    {{-- Landmark / Residential Status --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-5">
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Landmark</label>
            <input name="landmark" x-model="f.landmark" class="inp" placeholder="Nearest landmark" value="{{ $f('landmark') }}">
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Residential Status <span class="text-red-500">*</span></label>
            <select name="residential_status" x-model="f.residential_status" @change="touch('residential_status')"
                :class="hasErr('residential_status') ? 'inp inp-err' : 'inp'">
                <option value="">Select</option>
                @foreach(['Owned','Rented','Living with Family'] as $rs)
                    <option value="{{ $rs }}" @selected($f('residential_status') === $rs)>{{ $rs }}</option>
                @endforeach
            </select>
            <p class="err" x-show="hasErr('residential_status')" x-text="errs.residential_status"></p>
        </div>
    </div>

    {{-- Living since / Living with --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-5">
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">When did you start living here</label>
            <input type="date" name="living_since" x-model="f.living_since" class="inp" value="{{ $f('living_since') }}">
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Living with</label>
            <select name="living_with" x-model="f.living_with" class="inp">
                <option value="">Select</option>
                @foreach(['Alone','Family','Roommate','Spouse'] as $lw)
                    <option value="{{ $lw }}" @selected($f('living_with') === $lw)>{{ $lw }}</option>
                @endforeach
            </select>
        </div>
    </div>

    {{-- Means of ID / ID Number --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-8">
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Means of Identification <span class="text-red-500">*</span></label>
            <select name="means_of_id" x-model="f.means_of_id" @change="touch('means_of_id')"
                :class="hasErr('means_of_id') ? 'inp inp-err' : 'inp'">
                <option value="">Select</option>
                @foreach(['National ID Card',"Driver's License",'International Passport',"Voter's Card"] as $id)
                    <option value="{{ $id }}" @selected($f('means_of_id') === $id)>{{ $id }}</option>
                @endforeach
            </select>
            <p class="err" x-show="hasErr('means_of_id')" x-text="errs.means_of_id"></p>
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">ID Number <span class="text-red-500">*</span></label>
            <input name="id_number" x-model="f.id_number" @blur="touch('id_number')"
                :class="hasErr('id_number') ? 'inp inp-err' : 'inp'"
                placeholder="Enter ID number" value="{{ $f('id_number') }}">
            <p class="err" x-show="hasErr('id_number')" x-text="errs.id_number"></p>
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

@push('scripts')
@php
$initDraftData = [
    'title'=>$f('title'),'first_name'=>$f('first_name'),'middle_name'=>$f('middle_name'),
    'last_name'=>$f('last_name'),'bvn'=>$f('bvn'),'nin'=>$f('nin'),
    'date_of_birth'=>$f('date_of_birth'),'gender'=>$f('gender'),'mobile'=>$f('mobile'),
    'other_number'=>$f('other_number'),'social_media'=>$f('social_media'),
    'home_address'=>$f('home_address'),'state'=>$f('state'),'lga'=>$f('lga'),
    'city'=>$f('city'),'landmark'=>$f('landmark'),'residential_status'=>$f('residential_status'),
    'living_since'=>$f('living_since'),'living_with'=>$f('living_with'),
    'means_of_id'=>$f('means_of_id'),'id_number'=>$f('id_number'),
    'email'=>$f('email'),
];
@endphp
<script>
const statesLgas = @json($statesLgas);
const initDraft  = @json($initDraftData);
const serverErrors = @json($errors->toArray());

function step1Form() {
    return {
        f: { ...initDraft },
        lgas: [],
        touched: {},
        errs: {},

        nameRe:  /^[a-zA-Z\s\-]+$/,
        elevenDigits: /^\d{11}$/,

        init() {
            // Pre-load LGAs if state is already set
            if (this.f.state) this.lgas = statesLgas[this.f.state] || [];

            // Populate server-side errors immediately
            Object.entries(serverErrors).forEach(([k, msgs]) => {
                this.errs[k] = msgs[0];
                this.touched[k] = true;
            });

            // Watch all required fields to revalidate on change
            this.$watch('f', () => this.validate(), { deep: true });
        },

        onStateChange() {
            this.lgas = statesLgas[this.f.state] || [];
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
            const v = (this.f[field] || '').trim();
            let msg = '';

            if (['first_name','last_name'].includes(field)) {
                if (!v) msg = 'This field is required.';
                else if (!this.nameRe.test(v)) msg = 'Only letters and hyphens allowed.';
            } else if (field === 'middle_name') {
                if (v && !this.nameRe.test(v)) msg = 'Only letters and hyphens allowed.';
            } else if (field === 'bvn') {
                if (!v) msg = 'BVN is required.';
                else if (!this.elevenDigits.test(v)) msg = 'BVN must be exactly 11 digits.';
            } else if (field === 'nin') {
                if (!v) msg = 'NIN is required.';
                else if (!this.elevenDigits.test(v)) msg = 'NIN must be exactly 11 digits.';
            } else if (field === 'date_of_birth') {
                if (!v) { msg = 'Date of birth is required.'; }
                else {
                    const dob = new Date(v);
                    const cutoff = new Date();
                    cutoff.setFullYear(cutoff.getFullYear() - 18);
                    if (dob > cutoff) msg = 'You must be at least 18 years old.';
                }
            } else if (field === 'gender') {
                if (!v) msg = 'Please select a gender.';
            } else if (field === 'mobile') {
                if (!v) msg = 'Mobile number is required.';
                else if (!this.elevenDigits.test(v)) msg = 'Mobile number must be exactly 11 digits.';
            } else if (field === 'other_number') {
                if (v && !this.elevenDigits.test(v)) msg = 'Other number must be exactly 11 digits.';
            } else if (field === 'home_address') {
                if (!v) msg = 'Home address is required.';
            } else if (field === 'state') {
                if (!v) msg = 'Please select a state.';
            } else if (field === 'lga') {
                if (!v) msg = 'Please select an LGA.';
            } else if (field === 'city') {
                if (!v) msg = 'City is required.';
            } else if (field === 'residential_status') {
                if (!v) msg = 'Please select your residential status.';
            } else if (field === 'means_of_id') {
                if (!v) msg = 'Please select your means of identification.';
            } else if (field === 'id_number') {
                if (!v) msg = 'ID number is required.';
            } else if (field === 'email') {
                if (!v) msg = 'Email address is required.';
                else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) msg = 'Please enter a valid email address.';
            }

            if (msg) this.errs[field] = msg;
            else delete this.errs[field];
        },

        validate() {
            const required = ['first_name','last_name','bvn','nin','date_of_birth','gender','mobile','home_address','state','lga','city','residential_status','means_of_id','id_number','email'];
            const optional = ['middle_name','other_number'];
            [...required, ...optional].forEach(f => { if (this.touched[f]) this.validateField(f); });
        },

        get canProceed() {
            const required = ['first_name','last_name','bvn','nin','date_of_birth','gender','mobile','home_address','state','lga','city','residential_status','means_of_id','id_number','email'];
            const allFilled = required.every(k => (this.f[k] || '').trim() !== '');
            if (!allFilled) return false;
            const tempErrs = {};
            required.forEach(field => {
                const v = (this.f[field] || '').trim();
                if (!v) { tempErrs[field] = true; return; }
                if (['first_name','last_name'].includes(field) && !this.nameRe.test(v)) tempErrs[field] = true;
                if (field === 'bvn' && !this.elevenDigits.test(v)) tempErrs[field] = true;
                if (field === 'nin' && !this.elevenDigits.test(v)) tempErrs[field] = true;
                if (field === 'mobile' && !this.elevenDigits.test(v)) tempErrs[field] = true;
                if (field === 'date_of_birth') {
                    const dob = new Date(v);
                    const cutoff = new Date(); cutoff.setFullYear(cutoff.getFullYear() - 18);
                    if (dob > cutoff) tempErrs[field] = true;
                }
                if (field === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) tempErrs[field] = true;
                if (field === 'other_number' && v && !this.elevenDigits.test(v)) tempErrs['other_number'] = true;
            });
            return Object.keys(tempErrs).length === 0;
        },

        trySubmit() {
            // Touch all required fields to show any missing errors
            const required = ['first_name','last_name','bvn','nin','date_of_birth','gender','mobile','home_address','state','lga','city','residential_status','means_of_id','id_number','email','middle_name','other_number'];
            required.forEach(f => { this.touched[f] = true; this.validateField(f); });
            if (!this.canProceed) return;
            this.$el.submit();
        },
    };
}
</script>
@endpush
