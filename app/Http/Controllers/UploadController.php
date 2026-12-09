<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Service;
use App\Models\ServiceComponent;
use App\Models\ServiceDetail;
use League\Csv\Reader;
use Illuminate\Support\Facades\Storage;
use Aws\S3\Exception\S3Exception;
use Aws\S3\S3Client;
use League\Flysystem\AwsS3v3\AwsS3Adapter;
use League\Flysystem\Filesystem;

class UploadController extends Controller
{
    function uploadCSV(Request $request){

        if ($request->hasFile('csv_file')) {
            $file = $request->file('csv_file');
            // dd($file);

            $open = fopen($file['pathname'], 'r');
            $row = 0;
            $count = $counter = 0;
            dd((fgetcsv($open)));
            while (($data = fgetcsv($open)) !== FALSE) {
                if ($row == 0) {    //headings on most files apart from pandora :(				
                    $row++;
                    continue;
                } else {
                    // if($this->request->data['type']=='Pandora' && $row == 2) 
                    // 	continue;	

                    $d[$count++] = $data;
                    $row++;
                }
            }
            fclose($open);
            dd($data);
            // Process the CSV file here
            // Example: Read and store data from the CSV file
            // Assuming $data contains the CSV data
            foreach ($data as $row) {
                // Insert into Services table
                $service = Service::create([
                    'type_code' => $row['Service Type Code'],
                    'type_name' => $row['Service Type Name'],
                    'code_name' => $row['Service Component Code'],
                ]);

                // Insert into Service Components table
                $serviceComponent = ServiceComponent::create([
                    'service_id' => $service->id,
                    'component_code' => $row['Service Component Code'],
                    'component_name' => $row['Service Component Name'],
                ]);

                // Insert into Service Details table
                ServiceDetail::create([
                    'service_id' => $service->id,
                    'component_id' => $serviceComponent->id,
                    'component_code' => $row['Service Component Code'],
                    'detail_code' => $row['Service Detail Code'],
                    'detail_desc' => $row['Service Detail Description'],
                    'service_level_tat' => $row['Service Level TAT'],
                ]);
            }

            return response()->json(['message' => 'CSV file uploaded successfully']);
        }

        return response()->json(['error' => 'No file uploaded'], 400);

            

    }


    // public function signRequest(Request $request)
    // {

    //     // dd($request->conditions[0]['acl']);
    //     // $request->validate([
    //     //     'key' => 'required|string',
    //     //     'contentType' => 'required|string',
    //     // ]);

    //     $key = $request->conditions[4]['key'];
    //     $contentType = $request->conditions[2]['Content-Type'];
    //     $expires = '+1 hour';

    //     $bucket = config('filesystems.disks.s3.bucket');
    //     $region = config('filesystems.disks.s3.region');
    //     $accessKey = config('filesystems.disks.s3.key');
    //     $secretKey = config('filesystems.disks.s3.secret');

    //     // Create an S3 client
    //     $s3Client = new S3Client([
    //         'version' => 'latest',
    //         'region'  => $region,
    //         'credentials' => [
    //             'key'    => $accessKey,
    //             'secret' => $secretKey,
    //         ],
    //     ]);

    //     // Generate the presigned URL
    //     $cmd = $s3Client->getCommand('PutObject', [
    //         'Bucket' => $bucket,
    //         'Key' => $key,
    //         'ContentType' => $contentType
    //     ]);

    //     $presignedRequest = $s3Client->createPresignedRequest($cmd, $expires);

    //     return response()->json([
    //         'signature' => (string) $presignedRequest->getUri(),
    //         'policy' => '', // You may need to generate a policy if required by your application
    //         'accessKey' => $accessKey,
    //         'success_action_status' => '201'
    //     ]);
    // }


    // public function uploadSuccess(Request $request)
    // {
    //     // Handle success, e.g. store in database
    //     return response()->json(['success' => true]);
    // }

    public function handleUpload(Request $request)
    {
        if ($request->isMethod('POST')) {
            $file = $request->file('qqfile');

            // Validation (adjust as needed)
            $this->validate($request, [
                'qqfile' => 'required|file|max:30000' // 30MB limit
            ]);

            // Configure S3 connection details (replace with your credentials)
            $config = [
                'key'    => config('filesystems.disks.s3.key'),
                'secret' => config('filesystems.disks.s3.secret'),
                'region' => config('filesystems.disks.s3.region'),
                'bucket' => config('filesystems.disks.s3.bucket'),
            ];

            // Create S3 adapter and filesystem
            $adapter = new AwsS3Adapter($config['key'], $config['secret'], $config['region'], $config['bucket']);
            $filesystem = new Filesystem($adapter);

            // Generate unique filename
            $filename = uniqid() . '.' . $file->getClientOriginalExtension();

            // Upload file to S3
            try {
                $filesystem->write($filename, fopen($file->getRealPath(), 'r+'));
            } catch (Exception $e) {
                return response()->json(['error' => 'Upload failed'], 500);
            }

            // Handle success
            return response()->json(['success' => true, 'filename' => $filename]);
        }

        return abort(405); // Method not allowed (only POST accepted)
    }
}
