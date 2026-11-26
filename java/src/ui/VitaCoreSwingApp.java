package ui;

import java.awt.BorderLayout;
import java.awt.GridLayout;
import java.io.IOException;
import javax.swing.BorderFactory;
import javax.swing.JButton;
import javax.swing.JComboBox;
import javax.swing.JFrame;
import javax.swing.JLabel;
import javax.swing.JOptionPane;
import javax.swing.JPanel;
import javax.swing.JPasswordField;
import javax.swing.JScrollPane;
import javax.swing.JTabbedPane;
import javax.swing.JTextArea;
import javax.swing.JTextField;
import javax.swing.SwingUtilities;
import servis.ApiBaglantiServisi;
import servis.YogunlukHesaplayici;

public class VitaCoreSwingApp extends JFrame {
    // Klasor yolunu gerektiginde kendi XAMPP URL'ine gore guncelleyebilirsin
    private static final String DEFAULT_API_BASE = "http://localhost/vitacore/api";

    private final ApiBaglantiServisi apiServisi;
    private final YogunlukHesaplayici hesaplayici;
    private final JTextField apiUrlField;
    private final JTextArea logArea;
    private final JLabel oturumLabel;

    public VitaCoreSwingApp() {
        super("VitaCore Klinik - Java OOP & Swing Istemci");
        this.apiServisi = new ApiBaglantiServisi(DEFAULT_API_BASE);
        this.hesaplayici = new YogunlukHesaplayici();

        setDefaultCloseOperation(JFrame.EXIT_ON_CLOSE);
        setSize(980, 680);
        setLocationRelativeTo(null);
        setLayout(new BorderLayout(10, 10));

        JPanel ustPanel = new JPanel(new BorderLayout(8, 8));
        ustPanel.setBorder(BorderFactory.createEmptyBorder(10, 10, 0, 10));

        apiUrlField = new JTextField(DEFAULT_API_BASE);
        oturumLabel = new JLabel("Oturum: Acik degil");

        ustPanel.add(new JLabel("API Adresi:"), BorderLayout.WEST);
        ustPanel.add(apiUrlField, BorderLayout.CENTER);
        ustPanel.add(oturumLabel, BorderLayout.EAST);
        add(ustPanel, BorderLayout.NORTH);

        JTabbedPane sekmeler = new JTabbedPane();
        sekmeler.addTab("Giris & Rol", girisPaneliOlustur());
        sekmeler.addTab("Panel & Yogunluk", dashboardPaneliOlustur());
        sekmeler.addTab("Hasta Kayit", hastaPaneliOlustur());
        sekmeler.addTab("Randevu & Slot", randevuPaneliOlustur());
        sekmeler.addTab("Muayene", muayenePaneliOlustur());
        sekmeler.addTab("Yonetim", yonetimPaneliOlustur());

        add(sekmeler, BorderLayout.CENTER);

        logArea = new JTextArea(7, 60);
        logArea.setEditable(false);
        JScrollPane logScroll = new JScrollPane(logArea);
        logScroll.setBorder(BorderFactory.createTitledBorder("API Yanit & Islem Kaydi"));
        add(logScroll, BorderLayout.SOUTH);
    }

    private ApiBaglantiServisi aktifApi() {
        String adres = apiUrlField.getText().trim();
        return new ApiBaglantiServisi(adres.isEmpty() ? DEFAULT_API_BASE : adres);
    }

    private void logYaz(String baslik, String icerik) {
        logArea.append("[" + baslik + "] " + icerik + "\n");
        logArea.setCaretPosition(logArea.getDocument().getLength());
    }

    private JPanel girisPaneliOlustur() {
        JPanel panel = new JPanel(new GridLayout(6, 2, 10, 10));
        panel.setBorder(BorderFactory.createEmptyBorder(16, 16, 16, 16));

        JTextField kullaniciField = new JTextField("bashekim");
        JPasswordField sifreField = new JPasswordField("123456");
        JComboBox<String> rolCombo = new JComboBox<>(new String[]{"", "admin", "danisma", "doktor"});
        JLabel yetkiBilgi = new JLabel(hesaplayici.rolYetkiAciklamasi("admin"));
        JButton girisBtn = new JButton("Giris Yap");

        rolCombo.addActionListener(e -> {
            String secilen = (String) rolCombo.getSelectedItem();
            yetkiBilgi.setText(hesaplayici.rolYetkiAciklamasi(secilen == null || secilen.isEmpty() ? "admin" : secilen));
        });

        girisBtn.addActionListener(e -> {
            String kAdi = kullaniciField.getText().trim();
            String sifre = new String(sifreField.getPassword());
            String rol = (String) rolCombo.getSelectedItem();
            if (kAdi.isEmpty() || sifre.isEmpty()) {
                JOptionPane.showMessageDialog(this, "Kullanici adi ve sifre bos birakilamaz.", "Uyari", JOptionPane.WARNING_MESSAGE);
                return;
            }
            try {
                String json = "{\"kullanici_adi\":\"" + kAdi + "\",\"sifre\":\"" + sifre + "\",\"rol\":\"" + rol + "\"}";
                String resp = aktifApi().postJson("/login.php", json);
                oturumLabel.setText("Oturum: " + kAdi);
                logYaz("LOGIN", resp);
            } catch (IOException ex) {
                logYaz("HATA", "Baglanti hatasi: " + ex.getMessage());
                JOptionPane.showMessageDialog(this, "PHP API'ye baglanilamadi.", "Hata", JOptionPane.ERROR_MESSAGE);
            }
        });

        panel.add(new JLabel("Kullanici Adi:"));
        panel.add(kullaniciField);
        panel.add(new JLabel("Sifre:"));
        panel.add(sifreField);
        panel.add(new JLabel("Rol Filtresi:"));
        panel.add(rolCombo);
        panel.add(new JLabel("Rol Yetkisi:"));
        panel.add(yetkiBilgi);
        panel.add(new JLabel(""));
        panel.add(girisBtn);
        return panel;
    }

    private JPanel dashboardPaneliOlustur() {
        JPanel panel = new JPanel(new BorderLayout(10, 10));
        panel.setBorder(BorderFactory.createEmptyBorder(16, 16, 16, 16));

        JPanel ust = new JPanel(new GridLayout(1, 3, 10, 10));
        JTextField bekleyenField = new JTextField("3");
        JTextField kapasiteField = new JTextField("20");
        JButton hesaplaBtn = new JButton("Yogunluk & Bekleme Hesapla");
        ust.add(bekleyenField);
        ust.add(kapasiteField);
        ust.add(hesaplaBtn);

        JButton apiOzetBtn = new JButton("API Ozet & Yogunluk Getir");
        JPanel altButon = new JPanel();
        altButon.add(apiOzetBtn);

        hesaplaBtn.addActionListener(e -> {
            try {
                int bekleyen = Integer.parseInt(bekleyenField.getText().trim());
                int kapasite = Integer.parseInt(kapasiteField.getText().trim());
                int dk = hesaplayici.tahminiBeklemeDakika(bekleyen, 12);
                String seviye = hesaplayici.yogunlukSeviyesiBelirle(bekleyen, kapasite);
                logYaz("HESAPLAYICI", "Bekleme: " + dk + " dk | Seviye: " + seviye);
            } catch (NumberFormatException ex) {
                JOptionPane.showMessageDialog(this, "Lutfen gecerli sayisal degerler girin.", "Hata", JOptionPane.ERROR_MESSAGE);
            }
        });

        apiOzetBtn.addActionListener(e -> {
            try {
                String ozet = aktifApi().get("/dashboard_ozet.php");
                String yogunluk = aktifApi().get("/yogunluk_analiz.php");
                logYaz("OZET", ozet);
                logYaz("YOGUNLUK", yogunluk);
            } catch (IOException ex) {
                logYaz("HATA", ex.getMessage());
            }
        });

        panel.add(ust, BorderLayout.NORTH);
        panel.add(altButon, BorderLayout.CENTER);
        return panel;
    }

    private JPanel hastaPaneliOlustur() {
        JPanel panel = new JPanel(new GridLayout(7, 2, 8, 8));
        panel.setBorder(BorderFactory.createEmptyBorder(16, 16, 16, 16));

        JTextField tcField = new JTextField();
        JTextField adField = new JTextField();
        JTextField soyadField = new JTextField();
        JTextField dogumField = new JTextField("1999-05-15");
        JComboBox<String> cinsiyetCombo = new JComboBox<>(new String[]{"K", "E"});
        JTextField telField = new JTextField("05320000000");
        JButton kaydetBtn = new JButton("Hasta Kaydet");

        kaydetBtn.addActionListener(e -> {
            String tc = tcField.getText().trim();
            String ad = adField.getText().trim();
            String soyad = soyadField.getText().trim();
            if (!tc.matches("[1-9][0-9]{10}") || ad.isEmpty() || soyad.isEmpty()) {
                JOptionPane.showMessageDialog(this, "11 haneli TC, Ad ve Soyad zorunludur.", "Uyari", JOptionPane.WARNING_MESSAGE);
                return;
            }
            try {
                String json = String.format(
                    "{\"tc_no\":\"%s\",\"ad\":\"%s\",\"soyad\":\"%s\",\"dogum_tarihi\":\"%s\",\"cinsiyet\":\"%s\",\"telefon\":\"%s\"}",
                    tc, ad, soyad, dogumField.getText().trim(), cinsiyetCombo.getSelectedItem(), telField.getText().trim()
                );
                String resp = aktifApi().postJson("/hasta_kaydet.php", json);
                logYaz("HASTA_KAYDET", resp);
            } catch (IOException ex) {
                logYaz("HATA", ex.getMessage());
            }
        });

        panel.add(new JLabel("TC No (11 hane):"));
        panel.add(tcField);
        panel.add(new JLabel("Ad:"));
        panel.add(adField);
        panel.add(new JLabel("Soyad:"));
        panel.add(soyadField);
        panel.add(new JLabel("Dogum Tarihi (YYYY-AA-GG):"));
        panel.add(dogumField);
        panel.add(new JLabel("Cinsiyet:"));
        panel.add(cinsiyetCombo);
        panel.add(new JLabel("Telefon:"));
        panel.add(telField);
        panel.add(new JLabel(""));
        panel.add(kaydetBtn);
        return panel;
    }

    private JPanel randevuPaneliOlustur() {
        JPanel panel = new JPanel(new GridLayout(6, 2, 8, 8));
        panel.setBorder(BorderFactory.createEmptyBorder(16, 16, 16, 16));

        JTextField hastaIdField = new JTextField("1");
        JTextField doktorIdField = new JTextField("1");
        JTextField tarihField = new JTextField("2026-11-26");
        JTextField saatField = new JTextField("10:00");
        JTextField notField = new JTextField("Swing istemciden randevu");
        JButton ekleBtn = new JButton("Randevu Olustur");

        ekleBtn.addActionListener(e -> {
            try {
                int hId = Integer.parseInt(hastaIdField.getText().trim());
                int dId = Integer.parseInt(doktorIdField.getText().trim());
                String json = String.format(
                    "{\"hasta_id\":%d,\"doktor_id\":%d,\"randevu_tarihi\":\"%s\",\"randevu_saati\":\"%s\",\"notlar\":\"%s\"}",
                    hId, dId, tarihField.getText().trim(), saatField.getText().trim(), notField.getText().trim()
                );
                String resp = aktifApi().postJson("/randevu_ekle.php", json);
                logYaz("RANDEVU_EKLE", resp);
            } catch (NumberFormatException ex) {
                JOptionPane.showMessageDialog(this, "Hasta ID ve Doktor ID sayisal olmalidir.", "Hata", JOptionPane.ERROR_MESSAGE);
            } catch (IOException ex) {
                logYaz("HATA", ex.getMessage());
            }
        });

        panel.add(new JLabel("Hasta ID:"));
        panel.add(hastaIdField);
        panel.add(new JLabel("Doktor ID:"));
        panel.add(doktorIdField);
        panel.add(new JLabel("Tarih (YYYY-AA-GG):"));
        panel.add(tarihField);
        panel.add(new JLabel("Saat (HH:MM):"));
        panel.add(saatField);
        panel.add(new JLabel("Not:"));
        panel.add(notField);
        panel.add(new JLabel(""));
        panel.add(ekleBtn);
        return panel;
    }

    private JPanel muayenePaneliOlustur() {
        JPanel panel = new JPanel(new GridLayout(5, 2, 8, 8));
        panel.setBorder(BorderFactory.createEmptyBorder(16, 16, 16, 16));

        JTextField randevuIdField = new JTextField("1");
        JTextField sikayetField = new JTextField();
        JTextField taniField = new JTextField();
        JTextField receteField = new JTextField();
        JButton kaydetBtn = new JButton("Muayene Kaydet & Tamamla");

        kaydetBtn.addActionListener(e -> {
            String sikayet = sikayetField.getText().trim();
            String tani = taniField.getText().trim();
            if (sikayet.isEmpty() || tani.isEmpty()) {
                JOptionPane.showMessageDialog(this, "Sikayet ve tani alanlari bos birakilamaz.", "Uyari", JOptionPane.WARNING_MESSAGE);
                return;
            }
            try {
                int rId = Integer.parseInt(randevuIdField.getText().trim());
                String json = String.format(
                    "{\"randevu_id\":%d,\"sikayet\":\"%s\",\"tani\":\"%s\",\"recete\":\"%s\"}",
                    rId, sikayet, tani, receteField.getText().trim()
                );
                String resp = aktifApi().postJson("/muayene_kaydet.php", json);
                logYaz("MUAYENE_KAYDET", resp);
            } catch (NumberFormatException ex) {
                JOptionPane.showMessageDialog(this, "Randevu ID sayisal olmalidir.", "Hata", JOptionPane.ERROR_MESSAGE);
            } catch (IOException ex) {
                logYaz("HATA", ex.getMessage());
            }
        });

        panel.add(new JLabel("Randevu ID:"));
        panel.add(randevuIdField);
        panel.add(new JLabel("Sikayet:"));
        panel.add(sikayetField);
        panel.add(new JLabel("Tani:"));
        panel.add(taniField);
        panel.add(new JLabel("Recete:"));
        panel.add(receteField);
        panel.add(new JLabel(""));
        panel.add(kaydetBtn);
        return panel;
    }

    private JPanel yonetimPaneliOlustur() {
        JPanel panel = new JPanel(new GridLayout(4, 2, 8, 8));
        panel.setBorder(BorderFactory.createEmptyBorder(16, 16, 16, 16));

        JTextField polAdiField = new JTextField();
        JTextField konumField = new JTextField("1. Kat");
        JTextField kapasiteField = new JTextField("20");
        JButton ekleBtn = new JButton("Poliklinik Ekle");

        ekleBtn.addActionListener(e -> {
            String ad = polAdiField.getText().trim();
            if (ad.isEmpty()) {
                JOptionPane.showMessageDialog(this, "Poliklinik adi zorunludur.", "Uyari", JOptionPane.WARNING_MESSAGE);
                return;
            }
            try {
                int kap = Integer.parseInt(kapasiteField.getText().trim());
                if (kap <= 0) {
                    JOptionPane.showMessageDialog(this, "Kapasite 0'dan buyuk olmalidir.", "Uyari", JOptionPane.WARNING_MESSAGE);
                    return;
                }
                String json = String.format(
                    "{\"poliklinik_adi\":\"%s\",\"konum\":\"%s\",\"gunluk_kapasite\":%d}",
                    ad, konumField.getText().trim(), kap
                );
                String resp = aktifApi().postJson("/poliklinik_ekle.php", json);
                logYaz("POLIKLINIK_EKLE", resp);
            } catch (NumberFormatException ex) {
                JOptionPane.showMessageDialog(this, "Kapasite sayisal olmalidir.", "Hata", JOptionPane.ERROR_MESSAGE);
            } catch (IOException ex) {
                logYaz("HATA", ex.getMessage());
            }
        });

        panel.add(new JLabel("Poliklinik Adi:"));
        panel.add(polAdiField);
        panel.add(new JLabel("Konum:"));
        panel.add(konumField);
        panel.add(new JLabel("Gunluk Kapasite:"));
        panel.add(kapasiteField);
        panel.add(new JLabel(""));
        panel.add(ekleBtn);
        return panel;
    }

    public static void main(String[] args) {
        SwingUtilities.invokeLater(() -> new VitaCoreSwingApp().setVisible(true));
    }
}