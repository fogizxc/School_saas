<?php

namespace Database\Seeders;

use App\Models\Lga;
use App\Models\State;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LgasTableSeeder extends Seeder
{
    /**
     * Run the database seeds for Indian Districts across all 28 States & 8 Union Territories.
     *
     * @return void
     */
    public function run()
    {
        DB::table('lgas')->delete();

        $districtsByState = [
            'Andhra Pradesh' => [
                'Alluri Sitharama Raju', 'Anakapalli', 'Ananthapuramu', 'Annamayya', 'Bapatla',
                'Chittoor', 'East Godavari', 'Eluru', 'Guntur', 'Kakinada', 'Konaseema',
                'Krishna', 'Kurnool', 'Nandyal', 'NTR (Vijayawada)', 'Palnadu',
                'Parvathipuram Manyam', 'Prakasam', 'Sri Potti Sriramulu Nellore', 'Sri Sathya Sai',
                'Srikakulam', 'Tirupati', 'Visakhapatnam', 'Vizianagaram', 'West Godavari', 'YSR Kadapa'
            ],
            'Arunachal Pradesh' => [
                'Itanagar Capital Complex', 'Papum Pare', 'Tawang', 'West Kameng', 'East Kameng',
                'Pakke Kessang', 'Kurung Kumey', 'Kra Daadi', 'Lower Subansiri', 'Kamle',
                'Upper Subansiri', 'West Siang', 'Shi Yomi', 'Siang', 'Upper Siang',
                'East Siang', 'Lepa Rada', 'Lower Siang', 'Dibang Valley', 'Lower Dibang Valley',
                'Anjaw', 'Lohit', 'Namsai', 'Changlang', 'Tirap', 'Longding'
            ],
            'Assam' => [
                'Baksa', 'Barpeta', 'Biswanath', 'Bongaigaon', 'Cachar (Silchar)', 'Charaideo',
                'Chirang', 'Darrang', 'Dhemaji', 'Dhubri', 'Dibrugarh', 'Dima Hasao',
                'Goalpara', 'Golaghat', 'Hailakandi', 'Hojai', 'Jorhat', 'Kamrup',
                'Kamrup Metropolitan (Guwahati)', 'Karbi Anglong', 'Karimganj', 'Kokrajhar',
                'Lakhimpur', 'Majuli', 'Morigaon', 'Nagaon', 'Nalbari', 'Sivasagar',
                'Sonitpur', 'South Salmara-Mankachar', 'Tinsukia', 'Udalguri', 'West Karbi Anglong'
            ],
            'Bihar' => [
                'Araria', 'Arwal', 'Aurangabad', 'Banka', 'Begusarai', 'Bhagalpur', 'Bhojpur',
                'Buxar', 'Darbhanga', 'East Champaran (Motihari)', 'Gaya', 'Gopalganj', 'Jamui',
                'Jehanabad', 'Kaimur (Bhabua)', 'Katihar', 'Khagaria', 'Kishanganj', 'Lakhisarai',
                'Madhepura', 'Madhubani', 'Munger', 'Muzaffarpur', 'Nalanda (Bihar Sharif)',
                'Nawada', 'Patna', 'Purnia', 'Rohtas (Sasaram)', 'Saharsa', 'Samastipur',
                'Saran (Chhapra)', 'Sheikhpura', 'Sheohar', 'Sitamarhi', 'Siwan', 'Supaul',
                'Vaishali (Hajipur)', 'West Champaran (Bettiah)'
            ],
            'Chhattisgarh' => [
                'Balod', 'Baloda Bazar', 'Balrampur', 'Bastar (Jagdalpur)', 'Bemetara', 'Bijapur',
                'Bilaspur', 'Dantewada (South Bastar)', 'Dhamtari', 'Durg', 'Gariaband',
                'Gaurela-Pendra-Marwahi', 'Janjgir-Champa', 'Jashpur', 'Kabirdham (Kawardha)',
                'Kanker (North Bastar)', 'Khairagarh-Chhuikhadan-Gandai', 'Kondagaon', 'Korba',
                'Korea', 'Mahasamund', 'Manendragarh-Chirmiri-Bharatpur', 'Mohla-Manpur-Ambagarh Chowki',
                'Mungeli', 'Narayanpur', 'Raigarh', 'Raipur', 'Rajnandgaon', 'Sarangarh-Bilaigarh',
                'Sakti', 'Sukma', 'Surajpur', 'Surguja (Ambikapur)'
            ],
            'Goa' => [
                'North Goa (Panaji)', 'South Goa (Margao)', 'Bardez (Mapusa)', 'Tiswadi',
                'Salcete', 'Mormugao (Vasco da Gama)', 'Ponda', 'Bicholim', 'Quepem', 'Canacona'
            ],
            'Gujarat' => [
                'Ahmedabad', 'Amreli', 'Anand', 'Aravalli', 'Banaskantha (Palanpur)', 'Bharuch',
                'Bhavnagar', 'Botad', 'Chhota Udaipur', 'Dahod', 'Dang (Ahwa)', 'Devbhumi Dwarka',
                'Gandhinagar', 'Gir Somnath', 'Jamnagar', 'Junagadh', 'Kheda (Nadiad)',
                'Kutch (Bhuj)', 'Mahisagar', 'Mehsana', 'Morbi', 'Narmada (Rajpipla)', 'Navsari',
                'Panchmahal (Godhra)', 'Patan', 'Porbandar', 'Rajkot', 'Sabarkantha (Himmatnagar)',
                'Surat', 'Surendranagar', 'Tapi (Vyara)', 'Vadodara', 'Valsad'
            ],
            'Haryana' => [
                'Ambala', 'Bhiwani', 'Charkhi Dadri', 'Faridabad', 'Fatehabad', 'Gurugram (Gurgaon)',
                'Hisar', 'Jhajjar', 'Jind', 'Kaithal', 'Karnal', 'Kurukshetra', 'Mahendragarh (Narnaul)',
                'Nuh', 'Palwal', 'Panchkula', 'Panipat', 'Rewari', 'Rohtak', 'Sirsa', 'Sonipat', 'Yamunanagar'
            ],
            'Himachal Pradesh' => [
                'Bilaspur', 'Chamba', 'Hamirpur', 'Kangra (Dharamshala)', 'Kinnaur (Reckong Peo)',
                'Kullu', 'Lahaul and Spiti (Keylong)', 'Mandi', 'Shimla', 'Sirmaur (Nahan)', 'Solan', 'Una'
            ],
            'Jharkhand' => [
                'Bokaro', 'Chatra', 'Deoghar', 'Dhanbad', 'Dumka', 'East Singhbhum (Jamshedpur)',
                'Garhwa', 'Giridih', 'Godda', 'Gumla', 'Hazaribagh', 'Jamtara', 'Khunti',
                'Koderma', 'Latehar', 'Lohardaga', 'Pakur', 'Palamu (Medininagar)', 'Ramgarh',
                'Ranchi', 'Sahebganj', 'Seraikela Kharsawan', 'Simdega', 'West Singhbhum (Chaibasa)'
            ],
            'Karnataka' => [
                'Bagalkote', 'Ballari (Bellary)', 'Belagavi (Belgaum)', 'Bengaluru Rural',
                'Bengaluru Urban', 'Bidar', 'Chamarajanagara', 'Chikkaballapura', 'Chikkamagaluru',
                'Chitradurga', 'Dakshina Kannada (Mangaluru)', 'Davanagere', 'Dharwad (Hubballi)',
                'Gadag', 'Hassan', 'Haveri', 'Kalaburagi (Gulbarga)', 'Kodagu (Madikeri)',
                'Kolar', 'Koppal', 'Mandya', 'Mysuru (Mysore)', 'Raichur', 'Ramanagara',
                'Shivamogga (Shimoga)', 'Tumakuru (Tumkur)', 'Udupi', 'Uttara Kannada (Karwar)',
                'Vijayanagara (Hosapete)', 'Vijayapura (Bijapur)', 'Yadgir'
            ],
            'Kerala' => [
                'Alappuzha', 'Ernakulam (Kochi)', 'Idukki (Painavu)', 'Kannur', 'Kasaragod',
                'Kollam', 'Kottayam', 'Kozhikode (Calicut)', 'Malappuram', 'Palakkad',
                'Pathanamthitta', 'Thiruvananthapuram', 'Thrissur', 'Wayanad (Kalpetta)'
            ],
            'Madhya Pradesh' => [
                'Agar Malwa', 'Alirajpur', 'Anuppur', 'Ashoknagar', 'Balaghat', 'Barwani',
                'Betul', 'Bhind', 'Bhopal', 'Burhanpur', 'Chhatarpur', 'Chhindwara', 'Damoh',
                'Datia', 'Dewas', 'Dhar', 'Dindori', 'Guna', 'Gwalior', 'Harda',
                'Hoshangabad (Narmadapuram)', 'Indore', 'Jabalpur', 'Jhabua', 'Katni',
                'Khandwa', 'Khargone', 'Mandla', 'Mandsaur', 'Morena', 'Narsinghpur',
                'Neemuch', 'Niwari', 'Panna', 'Raisen', 'Rajgarh', 'Ratlam', 'Rewa',
                'Sagar', 'Satna', 'Sehore', 'Seoni', 'Shahdol', 'Shajapur', 'Sheopur',
                'Shivpuri', 'Sidhi', 'Singrauli', 'Tikamgarh', 'Ujjain', 'Umaria', 'Vidisha'
            ],
            'Maharashtra' => [
                'Ahmednagar (Ahilyanagar)', 'Akola', 'Amravati', 'Beed', 'Bhandara', 'Buldhana',
                'Chandrapur', 'Chhatrapati Sambhajinagar (Aurangabad)', 'Dhule', 'Gadchiroli',
                'Gondia', 'Hingoli', 'Jalgaon', 'Jalna', 'Kolhapur', 'Latur', 'Mumbai City',
                'Mumbai Suburban', 'Nagpur', 'Nanded', 'Nandurbar', 'Nashik', 'Navi Mumbai',
                'Dharashiv (Osmanabad)', 'Palghar', 'Parbhani', 'Pune', 'Raigad (Alibag)',
                'Ratnagiri', 'Sangli', 'Satara', 'Sindhudurg', 'Solapur', 'Thane', 'Wardha',
                'Washim', 'Yavatmal'
            ],
            'Manipur' => [
                'Bishnupur', 'Chandel', 'Churachandpur', 'Imphal East', 'Imphal West',
                'Jiribam', 'Kakching', 'Kamjong', 'Kangpokpi', 'Noney', 'Pherzawl',
                'Senapati', 'Tamenglong', 'Tengnoupal', 'Thoubal', 'Ukhrul'
            ],
            'Meghalaya' => [
                'East Garo Hills', 'East Jaintia Hills', 'East Khasi Hills (Shillong)',
                'Eastern West Khasi Hills', 'North Garo Hills', 'Ri-Bhoi', 'South Garo Hills',
                'South West Garo Hills', 'South West Khasi Hills', 'West Garo Hills (Tura)',
                'West Jaintia Hills', 'West Khasi Hills'
            ],
            'Mizoram' => [
                'Aizawl', 'Champhai', 'Hnahthial', 'Khawzawl', 'Kolasib',
                'Lawngtlai', 'Lunglei', 'Mamit', 'Saitual', 'Serchhip', 'Siaha'
            ],
            'Nagaland' => [
                'Chumoukedima', 'Dimapur', 'Kiphire', 'Kohima', 'Longleng', 'Mokokchung',
                'Mon', 'Niuland', 'Noklak', 'Peren', 'Phek', 'Shamator', 'Tseminyu',
                'Tuensang', 'Wokha', 'Zunheboto'
            ],
            'Odisha' => [
                'Angul', 'Balangir', 'Balasore (Baleswar)', 'Bargarh', 'Bhadrak', 'Boudh',
                'Cuttack', 'Deogarh', 'Dhenkanal', 'Gajapati', 'Ganjam (Berhampur)',
                'Jagatsinghpur', 'Jajpur', 'Jharsuguda', 'Kalahandi', 'Kandhamal',
                'Kendrapara', 'Kendujhar (Keonjhar)', 'Khordha (Bhubaneswar)', 'Koraput',
                'Malkangiri', 'Mayurbhanj', 'Nabarangpur', 'Nayagarh', 'Nuapada',
                'Puri', 'Rayagada', 'Sambalpur', 'Subarnapur (Sonepur)', 'Sundargarh (Rourkela)'
            ],
            'Punjab' => [
                'Amritsar', 'Barnala', 'Bathinda', 'Faridkot', 'Fatehgarh Sahib', 'Fazilka',
                'Ferozepur', 'Gurdaspur', 'Hoshiarpur', 'Jalandhar', 'Kapurthala', 'Ludhiana',
                'Malerkotla', 'Mansa', 'Moga', 'Muktsar (Sri Muktsar Sahib)', 'Pathankot',
                'Patiala', 'Rupnagar (Ropar)', 'Sahibzada Ajit Singh Nagar (Mohali)',
                'Sangrur', 'Shahid Bhagat Singh Nagar (Nawanshahr)', 'Tarn Taran'
            ],
            'Rajasthan' => [
                'Ajmer', 'Alwar', 'Anupgarh', 'Balotra', 'Banswara', 'Baran', 'Barmer',
                'Beawar', 'Bharatpur', 'Bhilwara', 'Bikaner', 'Bundi', 'Chittorgarh',
                'Churu', 'Dausa', 'Deeg', 'Dholpur', 'Didwana-Kuchaman', 'Dudu', 'Dungarpur',
                'Gangapur City', 'Hanumangarh', 'Jaipur', 'Jaipur Rural', 'Jaisalmer',
                'Jalore', 'Jhalawar', 'Jhunjhunu', 'Jodhpur', 'Jodhpur Rural', 'Karauli',
                'Kekri', 'Khairthal-Tijara', 'Kota', 'Kotputli-Behror', 'Nagaur',
                'Neem Ka Thana', 'Pali', 'Phalodi', 'Pratapgarh', 'Rajsamand', 'Salumbar',
                'Sanchore', 'Sawai Madhopur', 'Shahpura', 'Sikar', 'Sirohi', 'Sri Ganganagar',
                'Tonk', 'Udaipur'
            ],
            'Sikkim' => [
                'Gangtok (East Sikkim)', 'Mangan (North Sikkim)', 'Namchi (South Sikkim)',
                'Geyzing (West Sikkim)', 'Pakyong', 'Soreng'
            ],
            'Tamil Nadu' => [
                'Ariyalur', 'Chengalpattu', 'Chennai', 'Coimbatore', 'Cuddalore', 'Dharmapuri',
                'Dindigul', 'Erode', 'Kallakurichi', 'Kanchipuram', 'Kanyakumari (Nagercoil)',
                'Karur', 'Krishnagiri', 'Madurai', 'Mayiladuthurai', 'Nagapattinam', 'Namakkal',
                'Nilgiris (Ooty)', 'Perambalur', 'Pudukkottai', 'Ramanathapuram', 'Ranipet',
                'Salem', 'Sivaganga', 'Tenkasi', 'Thanjavur', 'Theni', 'Thoothukudi (Tuticorin)',
                'Tiruchirappalli (Trichy)', 'Tirunelveli', 'Tirupathur', 'Tiruppur', 'Tiruvallur',
                'Tiruvannamalai', 'Tiruvarur', 'Vellore', 'Viluppuram', 'Virudhunagar'
            ],
            'Telangana' => [
                'Adilabad', 'Bhadradri Kothagudem', 'Hyderabad', 'Jagtial', 'Jangaon',
                'Jayashankar Bhupalpally', 'Jogulamba Gadwal', 'Kamareddy', 'Karimnagar',
                'Khammam', 'Kumuram Bheem Asifabad', 'Mahabubabad', 'Mahabubnagar',
                'Mancherial', 'Medak', 'Medchal-Malkajgiri', 'Mulugu', 'Nagarkurnool',
                'Nalgonda', 'Narayanpet', 'Nirmal', 'Nizamabad', 'Peddapalli', 'Rajanna Sircilla',
                'Ranga Reddy', 'Sangareddy', 'Siddipet', 'Suryapet', 'Vikarabad', 'Wanaparthy',
                'Warangal', 'Hanamkonda', 'Yadadri Bhuvanagiri'
            ],
            'Tripura' => [
                'Dhalai (Ambassa)', 'Gomati (Udaipur)', 'Khowai', 'North Tripura (Dharmanagar)',
                'Sepahijala (Bishramganj)', 'South Tripura (Belonia)', 'Unakoti (Kailashahar)',
                'West Tripura (Agartala)'
            ],
            'Uttar Pradesh' => [
                'Agra', 'Aligarh', 'Ambedkar Nagar', 'Amethi', 'Amroha (Jyotiba Phule Nagar)',
                'Auraiya', 'Ayodhya (Faizabad)', 'Azamgarh', 'Baghpat', 'Bahraich', 'Ballia',
                'Balrampur', 'Banda', 'Barabanki', 'Bareilly', 'Basti', 'Bhadohi', 'Bijnor',
                'Budaun', 'Bulandshahr', 'Chandauli', 'Chitrakoot', 'Deoria', 'Etah', 'Etawah',
                'Farrukhabad', 'Fatehpur', 'Firozabad', 'Gautam Buddha Nagar (Noida)', 'Ghaziabad',
                'Ghazipur', 'Gonda', 'Gorakhpur', 'Hamirpur', 'Hapur', 'Hardoi', 'Hathras',
                'Jalaun (Orai)', 'Jaunpur', 'Jhansi', 'Kannauj', 'Kanpur Dehat', 'Kanpur Nagar',
                'Kasganj', 'Kaushambi', 'Kheri (Lakhimpur)', 'Kushinagar', 'Lalitpur', 'Lucknow',
                'Maharajganj', 'Mahoba', 'Mainpuri', 'Mathura', 'Mau', 'Meerut', 'Mirzapur',
                'Moradabad', 'Muzaffarnagar', 'Pilibhit', 'Pratapgarh', 'Prayagraj (Allahabad)',
                'Raebareli', 'Rampur', 'Saharanpur', 'Sambhal', 'Sant Kabir Nagar', 'Shahjahanpur',
                'Shamli', 'Shravasti', 'Siddharthnagar', 'Sitapur', 'Sonbhadra', 'Sultanpur', 'Unnao', 'Varanasi'
            ],
            'Uttarakhand' => [
                'Almora', 'Bageshwar', 'Chamoli (Gopeshwar)', 'Champawat', 'Dehradun',
                'Haridwar', 'Nainital', 'Pauri Garhwal', 'Pithoragarh', 'Rudraprayag',
                'Tehri Garhwal', 'Udham Singh Nagar (Rudrapur)', 'Uttarkashi'
            ],
            'West Bengal' => [
                'Alipurduar', 'Bankura', 'Birbhum', 'Cooch Behar', 'Dakshin Dinajpur',
                'Darjeeling', 'Hooghly (Chinsurah)', 'Howrah', 'Jalpaiguri', 'Jhargram',
                'Kalimpong', 'Kolkata', 'Malda', 'Murshidabad (Baharampur)', 'Nadia (Krishnanagar)',
                'North 24 Parganas (Barasat)', 'Paschim Bardhaman (Asansol/Durgapur)',
                'Paschim Medinipur (Midnapore)', 'Purba Bardhaman (Bardhaman)', 'Purba Medinipur (Tamluk)',
                'Purulia', 'South 24 Parganas (Alipore)', 'Uttar Dinajpur'
            ],
            'Andaman and Nicobar Islands' => [
                'Nicobar', 'North and Middle Andaman', 'South Andaman (Port Blair)'
            ],
            'Chandigarh' => [
                'Chandigarh'
            ],
            'Dadra and Nagar Haveli and Daman and Diu' => [
                'Daman', 'Diu', 'Dadra and Nagar Haveli (Silvassa)'
            ],
            'Delhi' => [
                'Central Delhi', 'East Delhi', 'New Delhi', 'North Delhi', 'North East Delhi',
                'North West Delhi (Rohini)', 'Shahdara', 'South Delhi', 'South East Delhi',
                'South West Delhi (Dwarka)', 'West Delhi'
            ],
            'Jammu and Kashmir' => [
                'Anantnag', 'Bandipora', 'Baramulla', 'Budgam', 'Doda', 'Ganderbal', 'Jammu',
                'Kathua', 'Kishtwar', 'Kulgam', 'Kupwara', 'Poonch', 'Pulwama', 'Rajouri',
                'Ramban', 'Reasi', 'Samba', 'Shopian', 'Srinagar', 'Udhampur'
            ],
            'Ladakh' => [
                'Leh', 'Kargil'
            ],
            'Lakshadweep' => [
                'Kavaratti', 'Agatti', 'Amini', 'Andrott', 'Kalpeni', 'Minicoy'
            ],
            'Puducherry' => [
                'Puducherry', 'Karaikal', 'Mahe', 'Yanam'
            ],
        ];

        foreach ($districtsByState as $stateName => $districts) {
            $state = State::where('name', $stateName)->first();
            if ($state) {
                foreach ($districts as $district) {
                    Lga::create([
                        'state_id' => $state->id,
                        'name' => $district,
                    ]);
                }
            }
        }
    }
}
