<?php

class ApiResponse
{
    public static function succes($data = null, $message=null, $code = 200)
    {
        return response()->json([
            'status' => 'succes',
            'message' => $message,
            'data' => $data,
        ], $code);

        if ($data !== null) {
            $body['data'] =  $data;
        }

        return response()->json($body, $code);
    }

    public static function error($message, $code, $error=null)
    {
        $body = [
            'status' => 'error',
            'message' => $message,
        ];

        if ($errors !== null) {
            $body['errors'] = $error;
        }

        return response->json($body, $code);
    }
}
