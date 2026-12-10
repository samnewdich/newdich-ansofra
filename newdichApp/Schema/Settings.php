<?php
namespace NewdichSchema;

class Settings{
    public const DOC_ROOT = DOC_ROOT;
    public const ROOT_DIRECTORY = ROOT_DIRECTORY;
    public const APP_VERSION = APP_VERSION;
    public const APP_NAME = APP_NAME;
    public const APP_URL = APP_URL;
    public const APP_TITLE = APP_TITLE;
    public const APP_DESCRIPTION = APP_DESCRIPTION;
    public const APP_SMTP = APP_SMTP;
    public const APP_PORT = APP_PORT;
    public const APP_OTP_EMAIL = APP_OTP_EMAIL;
    public const APP_OTP_EMAIL_PASSWORD = APP_OTP_EMAIL_PASSWORD;
    public const APP_SENDING_EMAIL = APP_SENDING_EMAIL;
    public const APP_SENDING_EMAIL_PASSWORD = APP_SENDING_EMAIL_PASSWORD;
    public const ALLOWED_ORIGINS = ALLOWED_ORIGINS;
    
    //FOR MAILING VIA RESEND
    public const RESEND_API_KEY = RESEND_API_KEY;
    public const RESEND_CUSTOMIZED_DOMAIN_EMAIL = RESEND_CUSTOMIZED_DOMAIN_EMAIL;
    public const RESEND_MAILING_ENDPOINT = RESEND_MAILING_ENDPOINT;    

    //for annotations
    public const APP_ANNOTATION_TITLE = APP_ANNOTATION_TITLE;
    public const SRC_ANNOTATION_TITLE = SRC_ANNOTATION_TITLE;

    //set server configuration
    public const SERVER = SERVER;
    public const SERVER_USER = SERVER_USER;
    public const SERVER_DB = SERVER_DB;
    public const SERVER_PASS = SERVER_PASS;

    //other configuration
    public const DOMAIN_NAME = DOMAIN_NAME;

    //JWT Configuratiom
    public const AUTH_KEY = AUTH_KEY;
    public const JWT_KEY = JWT_KEY;
    public const JWT_EXPIRY = JWT_EXPIRY;
    public const JWT_SECURE_LEVEL = JWT_SECURE_LEVEL;
    public const JWT_SAMESITE = JWT_SAMESITE;
    public const JWT_HASH_ALGORITHM = JWT_HASH_ALGORITHM;

    //for redis caching
    public const REDIS_SERVER_IP = REDIS_SERVER_IP;
    public const REDIS_SERVER_PORT = REDIS_SERVER_PORT;
    public const REDIS_AUTH_PASSWORD = REDIS_AUTH_PASSWORD;

    //for file and uploading
    public const UPLOAD_DIRECTORY = UPLOAD_DIRECTORY;
    public const MAX_UPLOAD_SIZE = MAX_UPLOAD_SIZE;

    //for paystack
    public const PAYSTACK_SECRET_KEY = PAYSTACK_SECRET_KEY;
    public const PAYSTACK_VERIFICATION_LINK = PAYSTACK_VERIFICATION_LINK;

    //for exchangerateapi
    public const EXCHANGERATE_APIKEY = EXCHANGERATE_APIKEY;
    public const EXCHANGERATE_LINK = EXCHANGERATE_LINK;

    //for google
    public const GOOGLE_CLIENT_ID = GOOGLE_CLIENT_ID;
    public const GOOGLE_CLIENT_SECRET = GOOGLE_CLIENT_SECRET;
    public const GOOGLE_REDIRECT_URI = GOOGLE_REDIRECT_URI;
}
?>