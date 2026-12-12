import { useState } from 'react';
import { Modal, Text, View } from 'react-native';
import { CameraView, useCameraPermissions } from 'expo-camera';
import { Btn } from './ui';

export function Scanner({ visible, onClose, onCode }: { visible: boolean; onClose: () => void; onCode: (c: string) => void }) {
  const [perm, request] = useCameraPermissions();
  const [done, setDone] = useState(false);
  return (
    <Modal visible={visible} animationType="slide" onRequestClose={onClose} onShow={() => setDone(false)}>
      <View style={{ flex: 1, backgroundColor: '#000' }}>
        {!perm?.granted ? (
          <View style={{ flex: 1, justifyContent: 'center', padding: 24 }}>
            <Text style={{ color: '#fff', textAlign: 'center', marginBottom: 16 }}>Camera permission is needed to scan the serial number barcode / QR.</Text>
            <Btn title="Allow camera" onPress={request} />
          </View>
        ) : (
          <CameraView style={{ flex: 1 }} facing="back"
            barcodeScannerSettings={{ barcodeTypes: ['qr', 'code128', 'code39', 'ean13', 'datamatrix'] }}
            onBarcodeScanned={done ? undefined : (r) => { setDone(true); onCode(r.data); onClose(); }} />
        )}
        <View style={{ position: 'absolute', top: '40%', left: '10%', right: '10%', height: 140, borderWidth: 3, borderColor: '#22c55e', borderRadius: 16 }} pointerEvents="none" />
        <View style={{ padding: 20 }}><Btn title="Close" kind="outline" onPress={onClose} /></View>
      </View>
    </Modal>
  );
}
