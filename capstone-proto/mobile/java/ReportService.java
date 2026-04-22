package com.safepath.app;

import okhttp3.*;
import java.io.IOException;

/**
 * SafePath Mobile Integration Sample
 * This Java class shows how to send a disaster report from an Android app
 * to the PHP backend API.
 */
public class ReportService {

    private static final String API_URL = "http://your-server-ip/capstone-proto/api/report_incident.php";
    private final OkHttpClient client = new OkHttpClient();

    public void sendReport(String type, String description, double lat, double lng, String severity) {
        // Build request body
        RequestBody formBody = new FormBody.Builder()
                .add("type", type)
                .add("description", description)
                .add("latitude", String.valueOf(lat))
                .add("longitude", String.valueOf(lng))
                .add("severity", severity)
                .add("csrf_token", "MOBILE_CLIENT_TOKEN") // In real app, handle token properly
                .build();

        Request request = new Request.Builder()
                .url(API_URL)
                .post(formBody)
                .build();

        client.newCall(request).enqueue(new Callback() {
            @Override
            public void onFailure(Call call, IOException e) {
                System.out.println("Error: " + e.getMessage());
            }

            @Override
            public void onResponse(Call call, Response response) throws IOException {
                if (response.isSuccessful()) {
                    String responseData = response.body().string();
                    System.out.println("Success: " + responseData);
                }
            }
        });
    }
}
