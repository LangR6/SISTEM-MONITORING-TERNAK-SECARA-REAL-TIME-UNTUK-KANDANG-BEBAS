
#include <Arduino.h>
#include <TinyGPSPlus.h>
#include <SPI.h>
#include <LoRa.h>

// ==========================================
// IDENTITAS TRACKER
// ==========================================
#define TRACKER_ID "TRACKER_01"

// ==========================================
// GPS NEO-6M
// ==========================================
#define GPS_RX 0
#define GPS_TX 1

// ==========================================
// LoRa SX1278
// ==========================================
#define LORA_SCK   4
#define LORA_MISO  5
#define LORA_MOSI  6
#define LORA_SS    7
#define LORA_RST   3
#define LORA_DIO0  10

#define LORA_FREQUENCY 433E6

// ==========================================
// INTERVAL PENGIRIMAN
// ==========================================
const unsigned long SEND_INTERVAL = 15UL * 60UL * 1000UL;
const unsigned long RETRY_INTERVAL = 5000UL;
const unsigned long STATUS_INTERVAL = 5000UL;

// ==========================================
// OBJEK DAN VARIABEL
// ==========================================
TinyGPSPlus gps;
HardwareSerial GPSSerial(1);

bool loraReady = false;
bool hasSentData = false;

unsigned long lastSendTime = 0;
unsigned long lastAttemptTime = 0;
unsigned long lastStatusTime = 0;

// ==========================================
// MEMBACA DATA GPS
// ==========================================
void readGPS() {
    while (GPSSerial.available() > 0) {
        char data = GPSSerial.read();
        gps.encode(data);
    }
}

// ==========================================
// MENAMPILKAN STATUS GPS
// ==========================================
void showGPSStatus() {
    Serial.println();
    Serial.println("========== GPS STATUS ==========");

    Serial.print("Karakter diterima : ");
    Serial.println(gps.charsProcessed());

    Serial.print("Jumlah satelit    : ");

    if (gps.satellites.isValid()) {
        Serial.println(gps.satellites.value());
    } else {
        Serial.println("Belum tersedia");
    }

    Serial.print("Lokasi valid      : ");
    Serial.println(gps.location.isValid() ? "YA" : "BELUM");

    if (gps.location.isValid()) {
        Serial.print("Latitude          : ");
        Serial.println(gps.location.lat(), 7);

        Serial.print("Longitude         : ");
        Serial.println(gps.location.lng(), 7);
    } else {
        Serial.println("Menunggu lokasi GPS...");
    }

    Serial.println("================================");
}

// ==========================================
// MEMERIKSA KESIAPAN GPS
// ==========================================
bool isGPSReady() {
    if (!gps.location.isValid()) {
        return false;
    }

    if (gps.location.age() > 10000) {
        return false;
    }

    if (!gps.satellites.isValid()) {
        return false;
    }

    if (gps.satellites.value() < 4) {
        return false;
    }

    return true;
}

// ==========================================
// MENGIRIM LOKASI MELALUI LoRa
// ==========================================
bool sendLocation() {
    Serial.println();
    Serial.println("======= PENGIRIMAN DATA =======");

    if (!isGPSReady()) {
        Serial.println("[GPS] Lokasi belum valid.");
        Serial.println("[GPS] Menunggu sinyal GPS...");
        return false;
    }

    if (!loraReady) {
        Serial.println("[LoRa] Modul belum siap.");
        return false;
    }

    double latitude = gps.location.lat();
    double longitude = gps.location.lng();
    unsigned long satellites = gps.satellites.value();

    // Format paket harus sesuai dengan Gateway:
    // TRACKER_ID,latitude,longitude,satellites
    String packet = String(TRACKER_ID) + "," +
                    String(latitude, 7) + "," +
                    String(longitude, 7) + "," +
                    String(satellites);

    Serial.print("Tracker ID : ");
    Serial.println(TRACKER_ID);

    Serial.print("Latitude   : ");
    Serial.println(latitude, 7);

    Serial.print("Longitude  : ");
    Serial.println(longitude, 7);

    Serial.print("Satelit    : ");
    Serial.println(satellites);

    Serial.print("Packet     : ");
    Serial.println(packet);

    LoRa.beginPacket();
    LoRa.print(packet);

    int result = LoRa.endPacket();

    if (result == 1) {
        Serial.println("[LoRa] Data berhasil dikirim.");
        Serial.println("[STATUS] Menunggu pengiriman berikutnya.");
        Serial.println("===============================");

        return true;
    }

    Serial.println("[LoRa] Pengiriman gagal.");
    Serial.println("===============================");

    return false;
}

// ==========================================
// SETUP
// ==========================================
void setup() {
    Serial.begin(115200);
    delay(2000);

    Serial.println();
    Serial.println("================================");
    Serial.println(" SMART LIVESTOCK MONITORING");
    Serial.println("       TRACKER DEVICE");
    Serial.println("================================");

    // Inisialisasi GPS
    GPSSerial.begin(9600, SERIAL_8N1, GPS_RX, GPS_TX);

    Serial.println("[GPS] UART aktif.");
    Serial.println("[GPS] Baudrate: 9600");

    // Inisialisasi LoRa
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

    Serial.println("[LoRa] Memulai modul...");

    if (LoRa.begin(LORA_FREQUENCY)) {
        loraReady = true;

        LoRa.setTxPower(17);
        LoRa.setSpreadingFactor(7);
        LoRa.setSignalBandwidth(125E3);
        LoRa.setCodingRate4(5);
        LoRa.enableCrc();

        Serial.println("[LoRa] Berhasil diinisialisasi.");
        Serial.println("[LoRa] Frekuensi: 433 MHz");
        Serial.println("[LoRa] Mode: Transmitter");
    } else {
        loraReady = false;

        Serial.println("[ERROR] LoRa gagal diinisialisasi!");
    }

    Serial.print("[TRACKER] ID: ");
    Serial.println(TRACKER_ID);

    Serial.println("[SYSTEM] Tracker berjalan.");
    Serial.println("[SYSTEM] Interval pengiriman: 15 menit");
    Serial.println("================================");
}

// ==========================================
// LOOP
// ==========================================
void loop() {
    // Membaca GPS secara terus-menerus
    readGPS();

    unsigned long now = millis();

    // Menampilkan status GPS setiap 5 detik
    if (now - lastStatusTime >= STATUS_INTERVAL) {
        lastStatusTime = now;
        showGPSStatus();
    }

    // Pengiriman pertama ketika GPS sudah siap
    bool firstSendReady = !hasSentData;

    // Pengiriman selanjutnya setiap 15 menit
    bool intervalReady = hasSentData &&
                         (now - lastSendTime >= SEND_INTERVAL);

    // Percobaan ulang setiap 5 detik jika gagal
    bool retryReady = (now - lastAttemptTime >= RETRY_INTERVAL);

    if ((firstSendReady || intervalReady) && retryReady) {
        lastAttemptTime = now;

        if (sendLocation()) {
            hasSentData = true;
            lastSendTime = now;
        }
    }

    delay(10);
}
