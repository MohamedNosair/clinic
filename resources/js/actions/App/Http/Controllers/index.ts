import DashboardController from './DashboardController';
import AccountsController from './AccountsController';
import AppointmentController from './AppointmentController';
import AppointmentStatusController from './AppointmentStatusController';
import PatientController from './PatientController';
import MedicalRecordController from './MedicalRecordController';
import PrescriptionController from './PrescriptionController';
import DoctorController from './DoctorController';
import ClinicController from './ClinicController';
import Settings from './Settings';

const Controllers = {
    DashboardController: Object.assign(
        DashboardController,
        DashboardController,
    ),
    AccountsController: Object.assign(AccountsController, AccountsController),
    AppointmentController: Object.assign(
        AppointmentController,
        AppointmentController,
    ),
    AppointmentStatusController: Object.assign(
        AppointmentStatusController,
        AppointmentStatusController,
    ),
    PatientController: Object.assign(PatientController, PatientController),
    MedicalRecordController: Object.assign(
        MedicalRecordController,
        MedicalRecordController,
    ),
    PrescriptionController: Object.assign(
        PrescriptionController,
        PrescriptionController,
    ),
    DoctorController: Object.assign(DoctorController, DoctorController),
    ClinicController: Object.assign(ClinicController, ClinicController),
    Settings: Object.assign(Settings, Settings),
};

export default Controllers;
