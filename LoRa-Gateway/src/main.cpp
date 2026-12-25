
#include <Arduino.h>
#include <SPI.h>
#include <LoRa.h>
#include <WiFi.h>
#include <HTTPClient.h>

// =====================================
// KONFIGURASI WIFI
// =====================================

const char* WIFI_SSID = "NAMA_WIFI_KAMU";
const char* WIFI_PASSWORD = "PASSWORD_WIFI_KAMU";

// Ganti dengan IP LAN komputer/laptop
// yang menjalankan Laravel.
const char* API_URL =
    "http://192.168.110.211:8000/api/tracker/location";

// =====================================
// PIN LORA RA-02 - ESP32 DEVKIT V1
// =====================================

#define LORA_SCK   18
#define LORA_MISO  19
#define LORA_MOSI  23
#define LORA_SS     5
#define LORA_RST   14
#define LORA_DIO0  26

#define LORA_FREQ 433E6

// =====================================
// TIMER KONEKSI WIFI
// =====================================

unsigned long lastWiFiAttempt = 0;
const unsigned long WIFI_RETRY_INTERVAL = 10000;

// =====================================
// FUNGSI KONEKSI WIFI
// =====================================

void connectWiFi() {
    if (WiFi.status() == WL_CONNECTED) {
        return;
    }

    if (millis() - lastWiFiAttempt < WIFI_RETRY_INTERVAL) {
        return;
    }

    lastWiFiAttempt = millis();

    Serial.println();
    Serial.println("[WIFI] Menghubungkan ke Wi-Fi...");

    WiFi.disconnect();
    WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
}

// =====================================
// FUNGSI KIRIM DATA KE LARAVEL
// =====================================

void sendToLaravel(
    String trackerID,
    float latitude,
    float longitude,
    int satellites,
    int rssi,
    float snr
) {
    if (WiFi.status() != WL_CONNECTED) {
        Serial.println("[WARNING] Wi-Fi belum terhubung.");
        Serial.println("[WARNING] Data belum dikirim ke Laravel.");
        return;
    }

    HTTPClient http;

    String payload = "{";
    payload += "\"tracker_code\":\"" + trackerID + "\",";
    payload += "\"latitude\":" + String(latitude, 7) + ",";
    payload += "\"longitude\":" + String(longitude, 7) + ",";
    payload += "\"satellites\":" + String(satellites) + ",";
    payload += "\"rssi\":" + String(rssi) + ",";
    payload += "\"snr\":" + String(snr, 2);
    payload += "}";

    Serial.println();
    Serial.println("[HTTP] Mengirim data ke Laravel...");
    Serial.println("Payload:");
    Serial.println(payload);

    http.begin(API_URL);
    http.addHeader("Content-Type", "application/json");
    http.setTimeout(10000);

    int httpCode = http.POST(payload);

    if (httpCode > 0) {
        Serial.print("[HTTP] Status code: ");
        Serial.println(httpCode);

        String response = http.getString();

        Serial.println("[HTTP] Respons Laravel:");
        Serial.println(response);

        if (httpCode == 201 || httpCode == 200) {
            Serial.println("[SUCCESS] Data berhasil dikirim!");
        } else {
            Serial.println("[WARNING] Laravel menolak atau gagal memproses data.");
        }
    } else {
        Serial.print("[ERROR] HTTP gagal: ");
        Serial.println(http.errorToString(httpCode));
    }

    http.end();
}

// =====================================
// SETUP
// =====================================

void setup() {
    Serial.begin(115200);
    delay(1000);

    Serial.println();
    Serial.println("================================");
    Serial.println("       LORA GATEWAY");
    Serial.println("================================");

    // Mulai Wi-Fi
    WiFi.mode(WIFI_STA);
    WiFi.begin(WIFI_SSID, WIFI_PASSWORD);

    Serial.println("[WIFI] Memulai koneksi...");

    // Mulai SPI LoRa
    SPI.begin(
        LORA_SCK,
        LORA_MISO,
        LORA_MOSI,
        LORA_SS
    );

    LoRa.setPins(
        LORA_SS,
        LORA_RST,
        LORA_DIO0
    );

    Serial.println("[LORA] Memulai modul...");

    if (!LoRa.begin(LORA_FREQ)) {
        Serial.println("[ERROR] LoRa gagal dimulai!");

        while (true) {
            delay(1000);
        }
    }

    // Parameter harus sama dengan Tracker
    LoRa.setSpreadingFactor(7);
    LoRa.setSignalBandwidth(125E3);
    LoRa.setCodingRate4(5);
    LoRa.enableCrc();

    Serial.println("[LORA] Modul berhasil dimulai!");
    Serial.println("[LORA] Frekuensi: 433 MHz");
    Serial.println("[LORA] Mode: Receiver");

    Serial.println("[GATEWAY] Menunggu data Tracker...");
    Serial.println("================================");
}

// =====================================
// LOOP
// =====================================

void loop() {

    // Periksa koneksi Wi-Fi
    connectWiFi();

    if (WiFi.status() == WL_CONNECTED) {
        static bool wifiPrinted = false;

        if (!wifiPrinted) {
            Serial.println("[WIFI] Berhasil terhubung!");
            Serial.print("[WIFI] IP Gateway: ");
            Serial.println(WiFi.localIP());
            wifiPrinted = true;
        }
    }

    // Periksa paket LoRa
    int packetSize = LoRa.parsePacket();

    if (packetSize) {

        String receivedData = "";

        while (LoRa.available()) {
            receivedData += (char)LoRa.read();
        }

        int rssi = LoRa.packetRssi();
        float snr = LoRa.packetSnr();

        Serial.println();
        Serial.println("======= DATA LORA DITERIMA =======");

        Serial.print("Data: ");
        Serial.println(receivedData);

        Serial.print("RSSI: ");
        Serial.print(rssi);
        Serial.println(" dBm");

        Serial.print("SNR: ");
        Serial.print(snr);
        Serial.println(" dB");

        // Format:
        // TRACKER_ID,latitude,longitude,satellites

        int firstComma = receivedData.indexOf(',');
        int secondComma = receivedData.indexOf(',', firstComma + 1);
        int thirdComma = receivedData.indexOf(',', secondComma + 1);

        if (
            firstComma > 0 &&
            secondComma > firstComma &&
            thirdComma > secondComma
        ) {
            String trackerID =
                receivedData.substring(0, firstComma);

            String latitudeText =
                receivedData.substring(firstComma + 1, secondComma);

            String longitudeText =
                receivedData.substring(secondComma + 1, thirdComma);

            String satellitesText =
                receivedData.substring(thirdComma + 1);

            float latitude = latitudeText.toFloat();
            float longitude = longitudeText.toFloat();
            int satellites = satellitesText.toInt();

            Serial.println("----------------------------------");
            Serial.print("Tracker ID: ");
            Serial.println(trackerID);

            Serial.print("Latitude: ");
            Serial.println(latitude, 7);

            Serial.print("Longitude: ");
            Serial.println(longitude, 7);

            Serial.print("Satelit: ");
            Serial.println(satellites);

            if (
                latitude >= -90 && latitude <= 90 &&
                longitude >= -180 && longitude <= 180 &&
                trackerID.length() > 0
            ) {
                Serial.println("[STATUS] Format data valid.");

                sendToLaravel(
                    trackerID,
                    latitude,
                    longitude,
                    satellites,
                    rssi,
                    snr
                );
            } else {
                Serial.println("[WARNING] Koordinat tidak valid!");
            }

        } else {
            Serial.println("[WARNING] Format data tidak valid!");
        }

        Serial.println("==================================");
    }
}
